<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Video extends Model
{
    protected $fillable = [
        'original_name',
        'stored_name',
        'optimized_name',
        'original_size',
        'optimized_size',
        'duration',
        'resolution',
        'status',
        'error_message',
    ];

    /**
     * Format ukuran file menjadi string yang mudah dibaca.
     */
    public function getFormattedOriginalSizeAttribute(): string
    {
        return $this->formatBytes($this->original_size);
    }

    public function getFormattedOptimizedSizeAttribute(): ?string
    {
        return $this->optimized_size ? $this->formatBytes($this->optimized_size) : null;
    }

    /**
     * Hitung persentase penghematan ukuran file.
     */
    public function getSavingsPercentAttribute(): ?float
    {
        if (!$this->optimized_size || $this->original_size == 0) {
            return null;
        }
        return round((1 - $this->optimized_size / $this->original_size) * 100, 1);
    }

    /**
     * Format bytes ke KB/MB/GB.
     */
    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 2) . ' ' . $units[$i];
    }
}
