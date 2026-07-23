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
     * Optimasi video untuk TikTok — PERTAHANKAN KUALITAS ASLI.
     *
     * Strategi:
     * - JANGAN upscale (resolusi tetap asli)
     * - Re-encode ke H.264 High Profile (TikTok kurang kompres)
     * - CRF 18 (near-lossless, kualitas asli terjaga)
     * - fast preset (hemat memory Railway)
     * - Unsharp filter (tajam & jernih)
     * - Kalau sudah H.264 High + fps ≤30 → stream copy (100% kualitas asli)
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

            $ffmpeg = PHP_OS_FAMILY === 'Windows'
                ? config('services.ffmpeg.path', 'ffmpeg')
                : 'ffmpeg';

            // Cek apakah perlu re-encode
            // Kalau sudah H.264 High Profile + fps ≤30 → stream copy (kualitas 100% asli)
            $canCopy = $info['codec'] === 'h264'
                    && $info['profile'] === 'high'
                    && $info['fps'] <= 30;

            if ($canCopy) {
                // STREAM COPY — 100% kualitas asli, tidak ada re-encode
                $cmd = "\"$ffmpeg\" -y -i \"$inputPath\" "
                     . "-c copy -movflags +faststart "
                     . "\"$outputPath\" 2>&1";
            } else {
                // RE-ENCODE — pertahankan resolusi asli, fokus kualitas
                $w = $info['width'];
                $h = $info['height'];

                // Filter: fps + unsharp (ketajaman)
                $filters = [];
                if ($info['fps'] > 30) {
                    $filters[] = "fps=30";
                }
                // Unsharp: bikin tajam & jernih
                $filters[] = "unsharp=5:5:1.0:3:3:0.5";

                $vf = !empty($filters) ? implode(',', $filters) : null;

                $cmd = "\"$ffmpeg\" -y -i \"$inputPath\" "
                     . ($vf ? "-vf \"$vf\" " : "")
                     . "-c:v libx264 "
                     . "-preset fast "              // hemat memory
                     . "-crf 18 "                   // near-lossless, kualitas asli
                     . "-profile:v high "            // TikTok jarang re-encode ulang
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
                'resolution'     => $info['width'] . 'x' . $info['height'],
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
