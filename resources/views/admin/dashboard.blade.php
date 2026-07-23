@extends('layouts.app')

@section('title', 'Dashboard Admin — TikTok Video Optimizer')

@section('content')
<div class="container py-5">
    {{-- Header --}}
    <div class="d-flex align-items-center justify-content-between mb-5 flex-wrap gap-3">
        <div>
            <h1 class="hero-title" style="font-size:2rem">
                <i class="bi bi-bar-chart-fill text-danger me-2"></i> Dashboard
            </h1>
            <p class="text-muted mb-0">Ringkasan aktivitas optimasi video.</p>
        </div>
        <a href="{{ route('home') }}" class="btn btn-outline-tiktok">
            <i class="bi bi-plus-circle me-2"></i> Upload Video Baru
        </a>
    </div>

    {{-- Stats Cards --}}
    <div class="stats-grid mb-5">
        <div class="stat-card">
            <div class="stat-value" style="color:var(--tiktok-red)">
                {{ $totalVideos }}
            </div>
            <div class="stat-label">Total Video</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color:#22c55e">
                {{ $completedVideos }}
            </div>
            <div class="stat-label">Berhasil Dioptimasi</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color:#ef4444">
                {{ $failedVideos }}
            </div>
            <div class="stat-label">Gagal</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color:#60a5fa">
                @php
                    $saved = $totalSaved;
                    $units = ['B', 'KB', 'MB', 'GB'];
                    $i = 0;
                    while ($saved >= 1024 && $i < count($units) - 1) {
                        $saved /= 1024;
                        $i++;
                    }
                @endphp
                {{ round($saved, 2) }} {{ $units[$i] }}
            </div>
            <div class="stat-label">Total Ukuran Dihemat</div>
        </div>
    </div>

    {{-- Video History Table --}}
    <div class="card-custom p-4">
        <h5 class="mb-4">
            <i class="bi bi-clock-history me-2"></i> Riwayat Video
        </h5>

        @if($videos->count() > 0)
            <div class="table-responsive">
                <table class="table table-custom mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nama File</th>
                            <th>Durasi</th>
                            <th>Resolusi</th>
                            <th>Ukuran Asli</th>
                            <th>Ukuran Optimasi</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($videos as $index => $video)
                        <tr>
                            <td class="text-muted">{{ $videos->firstItem() + $index }}</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-file-earmark-play text-danger me-2"></i>
                                    <span class="text-truncate" style="max-width:200px" title="{{ $video->original_name }}">
                                        {{ $video->original_name }}
                                    </span>
                                </div>
                            </td>
                            <td>{{ $video->duration ?? '-' }}</td>
                            <td>{{ $video->resolution ?? '-' }}</td>
                            <td>{{ $video->formatted_original_size }}</td>
                            <td>
                                @if($video->formatted_optimized_size)
                                    <span class="text-success">{{ $video->formatted_optimized_size }}</span>
                                    <br>
                                    <small class="text-success">-{{ $video->savings_percent }}%</small>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $badgeClass = match($video->status) {
                                        'uploaded' => 'badge-uploaded',
                                        'processing' => 'badge-processing',
                                        'completed' => 'badge-completed',
                                        'failed' => 'badge-failed',
                                        default => 'badge-uploaded',
                                    };
                                    $statusLabel = match($video->status) {
                                        'uploaded' => 'Diupload',
                                        'processing' => 'Proses',
                                        'completed' => 'Selesai',
                                        'failed' => 'Gagal',
                                        default => $video->status,
                                    };
                                @endphp
                                <span class="badge-status {{ $badgeClass }}">{{ $statusLabel }}</span>
                            </td>
                            <td class="text-muted small">{{ $video->created_at->format('d M Y H:i') }}</td>
                            <td>
                                <div class="d-flex gap-2">
                                    @if($video->status === 'completed')
                                        <a href="{{ route('video.download', $video) }}"
                                           class="btn btn-sm btn-outline-success rounded-pill"
                                           title="Download">
                                            <i class="bi bi-download"></i>
                                        </a>
                                    @endif
                                    <form action="{{ route('admin.video.destroy', $video) }}" method="POST"
                                          onsubmit="return confirm('Yakin ingin menghapus video ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="mt-4">
                {{ $videos->links() }}
            </div>
        @else
            <div class="text-center py-5">
                <i class="bi bi-inbox" style="font-size:3rem;color:var(--tiktok-text-muted)"></i>
                <p class="text-muted mt-3">Belum ada video yang diproses.</p>
                <a href="{{ route('home') }}" class="btn btn-tiktok mt-2">
                    <i class="bi bi-upload me-2"></i> Upload Video Pertama
                </a>
            </div>
        @endif
    </div>
</div>
@endsection
