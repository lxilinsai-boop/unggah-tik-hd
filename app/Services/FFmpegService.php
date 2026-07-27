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
     */
    private function calcTarget(int $w, int $h): array
    {
        $isPortrait = $h > $w;

        if ($isPortrait) {
            if ($w >= 1080) return [$w, $h];
            $tw = 1080;
            $th = (int) round($h * 1080 / $w);
            $th -= $th % 2;
            return [$tw, $th];
        } else {
            if ($h >= 1080) return [$w, $h];
            $th = 1080;
            $tw = (int) round($w * 1080 / $h);
            $tw -= $tw % 2;
            return [$tw, $th];
        }
    }

    /**
     * Optimasi video untuk TikTok — ANTI BLUR + MP4 OUTPUT.
     *
     * Strategi:
     * 1. Upscale ke1080p (TikTok kurang kompres video1080p)
     * 2. H.264 High Profile (TikTok jarang re-encode)
     * 3. Bitrate tinggi (survive kompresi)
     * 4. Output MP4 dengan faststart
     * 5. Lanczos + Unsharp untuk ketajaman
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
                $filters[] = "scale={$tw}:{$th}:flags=lanczos";
            }
            if ($info['fps'] > 30) {
                $filters[] = "fps=30";
            }
            $filters[] = "unsharp=5:5:1.0:5:5:0.3";

            $vf = implode(',', $filters);

            // Encode ke MP4 dengan H.264 High Profile
            // ultrafast preset = hemat memory untuk Railway free tier
            // CRF 18 = kualitas tinggi
            // Bitrate tinggi = survive kompresi TikTok
            $cmd = "\"$ffmpeg\" -y -i \"$inputPath\" "
                 . "-vf \"$vf\" "
                 . "-c:v libx264 "
                 . "-preset ultrafast "        // hemat memory Railway
                 . "-crf 18 "                  // kualitas tinggi
                 . "-b:v 10000k "              //10Mbps bitrate
                 . "-maxrate 12000k "
                 . "-bufsize 10000k "
                 . "-profile:v high "
                 . "-level 4.1 "
                 . "-c:a aac -b:a 256k "
                 . "-pix_fmt yuv420p "
                 . "-movflags +faststart "
                 . "-threads 1 "
                 . "-f mp4 "                   // PAKSA output MP4
                 . "\"$outputPath\" 2>&1";

            Log::info("FFmpeg cmd: $cmd");

            exec($cmd, $out, $code);

            if ($code !== 0) {
                $errorMsg = implode("\n", array_slice($out, -10));
                Log::error("FFmpeg output: " . implode("\n", $out));
                throw new \Exception("FFmpeg exit code $code: $errorMsg");
            }

            if (!file_exists($outputPath) || filesize($outputPath) === 0) {
                throw new \Exception('Output file missing or empty');
            }

            // Verify output is valid MP4
            $checkCmd = "\"$ffprobe\" -v quiet -print_format json -show_format \"$outputPath\" 2>&1";
            $checkJson = shell_exec(str_replace('$ffprobe', $ffmpeg ? 'ffprobe' : 'ffprobe', $checkCmd));
            $checkData = json_decode($checkJson, true);
            if (!$checkData || !isset($checkData['format'])) {
                Log::warning("Output file may not be valid MP4, but file exists");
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
