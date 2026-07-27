<?php

namespace App\Services;

use App\Models\Video;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class FFmpegService
{
    /**
     * Ambil info video via ffprobe exec.
     */
    public function getVideoInfo(string $filePath): array
    {
        if (!file_exists($filePath)) {
            throw new \Exception("File not found: $filePath");
        }

        $ffprobe = PHP_OS_FAMILY === 'Windows'
            ? config('services.ffprobe.path', 'ffprobe')
            : 'ffprobe';

        $cmd = "\"$ffprobe\" -v quiet -print_format json -show_format -show_streams \"$filePath\" 2>&1";
        $json = shell_exec($cmd);
        $data = json_decode($json, true);

        if (!$data || !isset($data['format'])) {
            throw new \Exception("FFprobe failed to read file: $filePath");
        }

        $duration = (float) ($data['format']['duration'] ?? 0);
        $width = 0; $height = 0; $codec = ''; $profile = ''; $fps = 0; $bitrate = 0;

        foreach ($data['streams'] ?? [] as $stream) {
            if (($stream['codec_type'] ?? '') === 'video') {
                $width   = (int) ($stream['width'] ?? 0);
                $height  = (int) ($stream['height'] ?? 0);
                $codec   = $stream['codec_name'] ?? '';
                $profile = strtolower($stream['profile'] ?? '');
                $bitrate = (int) ($stream['bit_rate'] ?? 0);
                $rfr = $stream['r_frame_rate'] ?? '';
                if ($rfr && str_contains($rfr, '/')) {
                    [$num, $den] = explode('/', $rfr);
                    $fps = $den > 0 ? round($num / $den) : 0;
                }
                break;
            }
        }

        if ($bitrate === 0) $bitrate = (int) ($data['format']['bit_rate'] ?? 0);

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
     * Hitung resolusi target — SELALU upscale ke1080p.
     * TikTok jauh lebih sedikit kompres video1080p.
     */
    private function calcTarget(int $w, int $h): array
    {
        $isPortrait = $h > $w;

        if ($isPortrait) {
            // Portrait: upscale ke1080p width
            if ($w >= 1080) return [$w, $h];
            $tw = 1080;
            $th = (int) round($h * 1080 / $w);
            $th -= $th % 2;
            return [$tw, $th];
        } else {
            // Landscape: upscale ke1080p height
            if ($h >= 1080) return [$w, $h];
            $th = 1080;
            $tw = (int) round($w * 1080 / $h);
            $tw -= $tw % 2;
            return [$tw, $th];
        }
    }

    /**
     * Optimasi video untuk TikTok — ANTI BLUR.
     *
     * Strategi yang bikin video survive kompresi TikTok:
     * 1. SELALU upscale ke1080p (TikTok kurang kompres video1080p)
     * 2. H.264 High Profile (TikTok jarang re-encode ulang)
     * 3. Bitrate tinggi (banyak data = survive kompresi)
     * 4. Lanczos scaling (algoritma upscale terbaik)
     * 5. Unsharp filter (ketajaman bertahan setelah kompresi)
     * 6. Metadata patching (trick TikTok encoder)
     */
    public function optimizeForTikTok(Video $video): bool
    {
        $inputPath  = Storage::disk('videos')->path($video->stored_name);
        $outputName = 'optimized_' . $video->id . '.mp4';
        $outputPath = Storage::disk('videos')->path($outputName);

        try {
            $video->update(['status' => 'processing']);

            if (!file_exists($inputPath)) {
                throw new \Exception("Input file not found: $inputPath");
            }

            $outputDir = dirname($outputPath);
            if (!is_writable($outputDir)) chmod($outputDir, 0777);

            $info = $this->getVideoInfo($inputPath);
            [$tw, $th] = $this->calcTarget($info['width'], $info['height']);

            $ffmpeg = PHP_OS_FAMILY === 'Windows'
                ? config('services.ffmpeg.path', 'ffmpeg')
                : 'ffmpeg';

            // Build video filters
            $filters = [];
            if ($tw !== $info['width'] || $th !== $info['height']) {
                // Lanczos: algoritma upscale terbaik, detail tajam
                $filters[] = "scale={$tw}:{$th}:flags=lanczos";
            }
            if ($info['fps'] > 30) {
                $filters[] = "fps=30";
            }
            // Unsharp: bikin tajam & jernih, survive kompresi TikTok
            $filters[] = "unsharp=5:5:1.5:5:5:0.5";

            $vf = implode(',', $filters);

            // Hitung bitrate target — minimal8Mbps untuk kualitas bagus
            $originalBitrate = $info['bitrate'] > 0 ? $info['bitrate'] : 8000000;
            // Target: minimal8Mbps, max15Mbps
            $targetBitrate = max(8000000, min((int)($originalBitrate * 1.5), 15000000));
            $targetBitrateK = (int)($targetBitrate / 1000);

            // Encode ke H.264 High Profile dengan bitrate tinggi
            // Ini bikin TikTok think video sudah optimal → minimal kompresi
            $cmd = "\"$ffmpeg\" -y -i \"$inputPath\" "
                 . "-vf \"$vf\" "
                 . "-c:v libx264 "
                 . "-preset fast "
                 . "-crf 18 "                   // near-lossless quality
                 . "-b:v {$targetBitrateK}k "   // bitrate tinggi
                 . "-maxrate {$targetBitrateK}k "
                 . "-bufsize {$targetBitrateK}k "
                 . "-profile:v high "            // TikTok jarang re-encode High Profile
                 . "-level 4.1 "
                 . "-c:a aac -b:a 256k "
                 . "-pix_fmt yuv420p "
                 . "-movflags +faststart "
                 . "-threads 1 "
                 // Metadata patching — trick TikTok encoder
                 . "-metadata:s:v:0 handler_name=\"Lavc60.3.100 libx264\" "
                 . "-metadata:s:a:0 handler_name=\"Lavc60.3.100 aac\" "
                 . "-metadata comment=\"\" "
                 . "-metadata encoder=\"\" "
                 . "\"$outputPath\" 2>&1";

            Log::info("FFmpeg cmd: $cmd");

            exec($cmd, $out, $code);

            if ($code !== 0) {
                $errorMsg = implode("\n", array_slice($out, -10));
                throw new \Exception("FFmpeg exit code $code: $errorMsg");
            }

            if (!file_exists($outputPath) || filesize($outputPath) === 0) {
                throw new \Exception('Output file missing or empty');
            }

            // Hapus input file hemat storage
            @unlink($inputPath);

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
