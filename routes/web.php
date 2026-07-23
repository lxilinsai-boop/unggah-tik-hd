<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\VideoController;
use Illuminate\Support\Facades\Route;

// Halaman utama - upload video
Route::get('/', [VideoController::class, 'index'])->name('home');

// Upload video (AJAX)
Route::post('/upload', [VideoController::class, 'upload'])->name('video.upload');

// Optimasi video (AJAX)
Route::post('/optimize/{video}', [VideoController::class, 'optimize'])->name('video.optimize');

// Cek status video (AJAX polling)
Route::get('/status/{video}', [VideoController::class, 'status'])->name('video.status');

// Download video yang sudah dioptimalkan
Route::get('/download/{video}', [VideoController::class, 'download'])->name('video.download');

// Stream video untuk preview (supports range requests untuk seek)
Route::get('/stream/{video}', [VideoController::class, 'stream'])->name('video.stream');

// Dashboard admin
Route::prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('admin.dashboard');
    Route::delete('/video/{video}', [AdminController::class, 'destroy'])->name('admin.video.destroy');
});
