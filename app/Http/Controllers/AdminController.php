<?php

namespace App\Http\Controllers;

use App\Models\Video;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    /**
     * Dashboard admin - statistik dan riwayat video.
     */
    public function index()
    {
        $totalVideos    = Video::count();
        $completedVideos = Video::where('status', 'completed')->count();
        $failedVideos   = Video::where('status', 'failed')->count();

        // Total ukuran yang dihemat (hanya video yang berhasil)
        $totalSaved = Video::where('status', 'completed')
            ->whereNotNull('optimized_size')
            ->selectRaw('SUM(original_size - optimized_size) as saved')
            ->value('saved') ?? 0;

        // Total ukuran asli
        $totalOriginalSize = Video::sum('original_size');
        $totalOptimizedSize = Video::where('status', 'completed')
            ->whereNotNull('optimized_size')
            ->sum('optimized_size');

        // Riwayat video terbaru
        $videos = Video::orderByDesc('created_at')->paginate(20);

        return view('admin.dashboard', compact(
            'totalVideos',
            'completedVideos',
            'failedVideos',
            'totalSaved',
            'totalOriginalSize',
            'totalOptimizedSize',
            'videos',
        ));
    }

    /**
     * Hapus record video dan file terkait.
     */
    public function destroy(Video $video)
    {
        // Hapus file dari storage
        if ($video->stored_name) {
            \Storage::disk('videos')->delete($video->stored_name);
        }
        if ($video->optimized_name) {
            \Storage::disk('videos')->delete($video->optimized_name);
        }

        $video->delete();

        return redirect()->route('admin.dashboard')->with('success', 'Video berhasil dihapus.');
    }
}
