<?php

namespace App\Console\Commands;

use App\Models\Video;
use App\Services\FFmpegService;
use Illuminate\Console\Command;

class ProcessVideo extends Command
{
    protected $signature = 'video:process {id}';
    protected $description = 'Proses optimasi video secara async (background)';

    public function handle(FFmpegService $ffmpeg): int
    {
        $video = Video::find($this->argument('id'));

        if (!$video) {
            $this->error("Video #{$this->argument('id')} tidak ditemukan.");
            return self::FAILURE;
        }

        $this->info("Memproses video #{$video->id}: {$video->original_name}");

        $ffmpeg->optimizeForTikTok($video);

        $video->refresh();

        if ($video->status === 'completed') {
            $this->info("✅ Selesai: {$video->formatted_optimized_size}");
            return self::SUCCESS;
        }

        $this->error("❌ Gagal: {$video->error_message}");
        return self::FAILURE;
    }
}
