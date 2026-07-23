<?php

namespace App\Services;

use App\Models\Video;
use FFMpeg\FFProbe;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class FFmpegService
{
    private ?FFProbe $ffprobe = null;

    private function ffprobe(): FFProbe
    {
        if (!$this->ffprobe) {
            // Auto-detect: Linux Docker = 'ffprobe', Windows = config path
            $path = PHP_OS_FAMILY === 'Windows'
                ? config('services.ffprobe.path', 'ffprobe')
                : 'ffprobe';
            $this->ffprobe = FFProbe::create([
                'ffprobe.binaries' => $path,
            ]);
        }
        return $this->ffprobe;
    }

    public function getVideoInfo(string $filePath): array
    {
        $probe   = $this->ffprobe();
        $format  = $probe->format($filePath);
        $streams = $probe->streams($filePath);
        $duration = (float) $format->get('duration');

        $width = 0;
        $height = 0;
        $codec = '';
        $fps = 0;
        $profile = '';
        $bitrate = 0;

        foreach ($streams->videos() as $v) {
            $width   = (int) $v->get('width');
            $height  = (int) $v->get('height');
            $codec   = $v->get('codec_name');
            $profile = strtolower((string) $v->get('profile'));
            $rfr = $v->get('r_frame_rate');
            if ($rfr && str_contains($rfr, '/')) {
                [$num, $den] = explode('/', $rfr);
                $fps = $den > 0 ? round($num / $den) : 0;
            }
            $bitrate = (int) $v->get('bit_rate');
            break;
        }

        if ($bitrate === 0) {
            $bitrate = (int) $format->get('bit_rate');
        }

        return [
            'duration'   => sprintf('%02d:%02d', floor($duration / 60), floor($duration % 60)),
            'resolution' => $width . 'x' . $height,
            'width'      => $width,
            'height'     => $height,
            'codec'      => $codec,
            'profile'    => $profile,
            'fps'        => (int) $fps,
            'bitrate'    => $bitrate,
        ];
    }

    /**
     * Hitung resolusi target.
     * SELALU upscale portrait ke 1080p width — TikTok jauh lebih sedikit
     * kompres video 1080p dibanding video kecil.
     */
    private function calcTarget(int $w, int $h): array
    {
        $isPortrait = $h > $w;

        if ($isPortrait) {
            // Portrait: SELALU ke 1080p width (TikTok preferred)
            if ($w >= 1080) return [$w, $h];
            $tw = 1080;
            $th = (int) round($h * 1080 / $w);
            $th -= $th % 2;
            return [$tw, $th];
        } else {
            // Landscape: ke 1080p height
            if ($h >= 1080) return [$w, $h];
            $th = 1080;
            $tw = (int) round($w * 1080 / $h);
            $tw -= $tw % 2;
            return [$tw, $th];
        }
    }

    /**
     * Optimasi video untuk TikTok — FOKUS KUALITAS & SMOOTHNESS.
     *
     * Parameter yang bikin video survive kompresi TikTok:
     * - 1080p resolution (TikTok kurang kompres video 1080p)
     * - H.264 High Profile (jarang di-reencode ulang TikTok)
     * - CRF 20 (kualitas tinggi, bitrate cukup)
     * - medium preset (encoding lebih halus dari fast)
     * - tune film (optimal untuk video real-world, motion smooth)
     * - Lanczos upscale (algoritma terbaik, tidak blur)
     * - Unsharp sharpening (ketajaman bertahan setelah kompresi)
     * - AAC 320kbps (audio maximum quality)
     */
    public function optimizeForTikTok(Video $video): bool
    {
        $inputPath  = Storage::disk('videos')->path($video->stored_name);
        $outputName = 'optimized_' . $video->id . '.mp4';
        $outputPath = Storage::disk('videos')->path($outputName);

        try {
            $video->update(['status' => 'processing']);

            $info = $this->getVideoInfo($inputPath);
            [$tw, $th] = $this->calcTarget($info['width'], $info['height']);

            $ffmpeg = PHP_OS_FAMILY === 'Windows'
                ? config('services.ffmpeg.path', 'ffmpeg')
                : 'ffmpeg';
            $input  = str_replace('\\', '/', $inputPath);
            $output = str_replace('\\', '/', $outputPath);

            // Cek apakah perlu re-encode
            $needsReencode = $tw !== $info['width']
                           || $th !== $info['height']
                           || $info['codec'] !== 'h264'
                           || $info['profile'] !== 'high'
                           || $info['fps'] > 30;

            if (!$needsReencode) {
                // Sudah optimal → stream copy
                $cmd = "\"$ffmpeg\" -y -i \"$input\" "
                     . "-c copy -movflags +faststart "
                     . "\"$output\" 2>&1";
            } else {
                // Build video filters
                $filters = [];
                if ($tw !== $info['width'] || $th !== $info['height']) {
                    // Lanczos: algoritma upscale terbaik, detail tajam
                    $filters[] = "scale={$tw}:{$th}:flags=lanczos";
                }
                if ($info['fps'] > 30) {
                    $filters[] = "fps=30";
                }
                // Unsharp: ketajaman yang survive kompresi TikTok
                $filters[] = "unsharp=5:5:1.0:5:5:0.0";

                $vf = implode(',', $filters);

                // FFmpeg command — OPTIMIZED FOR TIKTOK QUALITY & SMOOTHNESS
                $cmd = "\"$ffmpeg\" -y -i \"$input\" "
                     . "-vf \"$vf\" "
                     . "-c:v libx264 "
                     . "-preset medium "         // medium: lebih halus dari fast
                     . "-crf 20 "                // kualitas tinggi, bitrate wajar
                     . "-tune film "             // optimal untuk video real-world
                     . "-profile:v high "        // High Profile: TikTok jarang re-encode
                     . "-level 4.1 "             // max compatibility
                     . "-c:a aac -b:a 320k "    // audio maximum quality
                     . "-pix_fmt yuv420p "
                     . "-movflags +faststart "   // moov atom di awal (streaming)
                     . "-threads 0 "
                     . "\"$output\" 2>&1";
            }

            exec($cmd, $out, $code);

            if ($code !== 0) {
                throw new \Exception('FFmpeg exit code ' . $code . ': ' . implode("\n", array_slice($out, -5)));
            }

            if (!file_exists($outputPath) || filesize($outputPath) === 0) {
                throw new \Exception('Output file missing or empty');
            }

            $video->update([
                'optimized_name' => $outputName,
                'optimized_size' => filesize($outputPath),
                'resolution'     => $tw . 'x' . $th,
                'status'         => 'completed',
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('FFmpeg failed: ' . $e->getMessage());
            $video->update([
                'status'        => 'failed',
                'error_message' => $e->getMessage(),
            ]);
            return false;
        }
    }

    public function cleanup(Video $video): void
    {
        if ($video->stored_name && Storage::disk('videos')->exists($video->stored_name)) {
            Storage::disk('videos')->delete($video->stored_name);
        }
        if ($video->optimized_name && Storage::disk('videos')->exists($video->optimized_name)) {
            Storage::disk('videos')->delete($video->optimized_name);
        }
    }
}
