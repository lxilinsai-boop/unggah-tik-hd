<?php

namespace App\Http\Controllers;

use App\Models\Video;
use App\Services\FFmpegService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class VideoController extends Controller
{
    public function index()
    {
        return view('home');
    }

    public function upload(Request $request)
    {
        $request->validate([
            'video' => 'required|file|mimes:mp4,mov,avi|max:512000',
        ], [
            'video.required' => 'Silakan pilih file video.',
            'video.mimes'    => 'Format video harus .mp4, .mov, atau .avi.',
            'video.max'      => 'Ukuran video maksimal 500MB.',
        ]);

        try {
            $file = $request->file('video');
            $storedName = Str::uuid() . '.' . $file->getClientOriginalExtension();
            $file->storeAs('', $storedName, 'videos');

            $fullPath = Storage::disk('videos')->path($storedName);
            $duration = '00:00';
            $resolution = '0x0';

            try {
                $info = (new FFmpegService)->getVideoInfo($fullPath);
                $duration = $info['duration'];
                $resolution = $info['resolution'];
            } catch (\Exception $e) {
                Log::warning('FFmpeg getVideoInfo failed: ' . $e->getMessage());
            }

            $video = Video::create([
                'original_name' => $file->getClientOriginalName(),
                'stored_name'   => $storedName,
                'original_size' => $file->getSize(),
                'duration'      => $duration,
                'resolution'    => $resolution,
                'status'        => 'uploaded',
            ]);

            return response()->json([
                'success' => true,
                'video'   => [
                    'id'         => $video->id,
                    'name'       => $video->original_name,
                    'size'       => $video->formatted_original_size,
                    'duration'   => $video->duration,
                    'resolution' => $video->resolution,
                    'status'     => $video->status,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Upload failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Upload gagal: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Optimasi video — terima option dari frontend toggle.
     */
    public function optimize(Request $request, Video $video, FFmpegService $ffmpegService)
    {
        if ($video->status === 'processing') {
            return response()->json([
                'success' => false,
                'message' => 'Video sedang dalam proses optimasi.',
            ], 409);
        }

        // Ambil option dari frontend
        $options = [
            'no_compress' => $request->input('no_compress', true),
            'upscale'     => $request->input('upscale', true),
        ];

        $result = $ffmpegService->optimizeForTikTok($video, $options);
        $video->refresh();

        if ($result) {
            return response()->json([
                'success'  => true,
                'message'  => 'Video berhasil dioptimalkan!',
                'video'    => [
                    'original_size'   => $video->formatted_original_size,
                    'optimized_size'  => $video->formatted_optimized_size,
                    'savings_percent' => $video->savings_percent,
                    'duration'        => $video->duration,
                    'resolution'      => $video->resolution,
                ],
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Gagal: ' . ($video->error_message ?? 'Unknown error'),
        ], 500);
    }

    public function status(Video $video)
    {
        return response()->json([
            'status'          => $video->status,
            'optimized_size'  => $video->formatted_optimized_size,
            'savings_percent' => $video->savings_percent,
            'error_message'   => $video->error_message,
        ]);
    }

    public function download(Video $video)
    {
        if ($video->status !== 'completed' || !$video->optimized_name) {
            return redirect()->route('home')->with('error', 'Video belum dioptimalkan.');
        }

        $path = Storage::disk('videos')->path($video->optimized_name);

        if (!file_exists($path)) {
            return redirect()->route('home')->with('error', 'File tidak ditemukan.');
        }

        return response()->download($path, 'tiktok_optimized_' . $video->original_name);
    }

    public function stream(Video $video)
    {
        if ($video->status !== 'completed' || !$video->optimized_name) {
            abort(404);
        }

        $path = Storage::disk('videos')->path($video->optimized_name);

        if (!file_exists($path)) {
            abort(404);
        }

        return response()->file($path, [
            'Content-Type' => 'video/mp4',
        ]);
    }
}
