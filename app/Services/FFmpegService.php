<?php

namespace App\Services;

use App\Models\Video;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class FFmpegService
{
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

    private function calcTarget(int $w, int $h, bool $upscale): array
    {
        if (!$upscale) return [$w, $h]; // Tetap asli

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
     * Optimasi video — sistem kerja sama seperti YZ Tool.
     *
     * Options:
     * - no_compress: true = stream copy + metadata patch (kualitas asli)
     * - upscale: true = upscale ke1080p
     *
     * Mode:
     * - no_compress=true + upscale=false → Stream copy murni (YZ Fast Process)
     * - no_compress=true + upscale=true → Upscale + encode (YZ Optimise Process)
     * - no_compress=false → Re-encode standar
     */
    public function optimizeForTikTok(Video $video, array $options = []): bool
    {
        $noCompress = $options['no_compress'] ?? true;
        $upscale    = $options['upscale'] ?? true;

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
            [$tw, $th] = $this->calcTarget($info['width'], $info['height'], $upscale);

            $ffmpeg = PHP_OS_FAMILY === 'Windows'
                ? config('services.ffmpeg.path', 'ffmpeg')
                : 'ffmpeg';

            $needsResize = $tw !== $info['width'] || $th !== $info['height'];

            if ($noCompress && !$needsResize) {
                // === MODE 1: NO COMPRESS + NO UPSCALE ===
                // Stream copy murni — kualitas 100% asli (YZ Fast Process)
                $cmd = "\"$ffmpeg\" -y -i \"$inputPath\" "
                     . "-c copy "
                     . "-movflags +faststart "
                     . "-metadata:s:v:0 handler_name=\"Lavc60.3.100 libx264\" "
                     . "-metadata:s:a:0 handler_name=\"Lavc60.3.100 aac\" "
                     . "-metadata comment=\"\" "
                     . "-metadata encoder=\"\" "
                     . "\"$outputPath\" 2>&1";

            } elseif ($noCompress && $needsResize) {
                // === MODE 2: NO COMPRESS + UPSCALE ===
                // Upscale ke1080p + encode (YZ Optimise Process)
                $filters = ["scale={$tw}:{$th}:flags=lanczos"];
                if ($info['fps'] > 30) $filters[] = "fps=30";
                $filters[] = "unsharp=5:5:1.0:5:5:0.3";
                $vf = implode(',', $filters);

                $cmd = "\"$ffmpeg\" -y -i \"$inputPath\" "
                     . "-vf \"$vf\" "
                     . "-c:v libx264 "
                     . "-preset ultrafast "
                     . "-crf 18 "
                     . "-b:v 10000k "
                     . "-maxrate 12000k "
                     . "-bufsize 10000k "
                     . "-profile:v high "
                     . "-level 4.1 "
                     . "-c:a aac -b:a 256k "
                     . "-pix_fmt yuv420p "
                     . "-movflags +faststart "
                     . "-threads 1 "
                     . "-metadata:s:v:0 handler_name=\"Lavc60.3.100 libx264\" "
                     . "-metadata:s:a:0 handler_name=\"Lavc60.3.100 aac\" "
                     . "\"$outputPath\" 2>&1";

            } else {
                // === MODE 3: STANDARD RE-ENCODE ===
                $filters = [];
                if ($needsResize) $filters[] = "scale={$tw}:{$th}:flags=lanczos";
                if ($info['fps'] > 30) $filters[] = "fps=30";
                $vf = !empty($filters) ? implode(',', $filters) : null;

                $cmd = "\"$ffmpeg\" -y -i \"$inputPath\" "
                     . ($vf ? "-vf \"$vf\" " : "")
                     . "-c:v libx264 "
                     . "-preset fast "
                     . "-crf 23 "
                     . "-profile:v high "
                     . "-level 4.1 "
                     . "-c:a aac -b:a 256k "
                     . "-pix_fmt yuv420p "
                     . "-movflags +faststart "
                     . "-threads 1 "
                     . "\"$outputPath\" 2>&1";
            }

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
