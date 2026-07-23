@extends('layouts.app')

@section('title', 'Unggah Tik HD — Video Anti Blur Upload TikTok')

@section('styles')
<style>
    /* Processing Animation */
    .process-icon-ring {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        border: 3px solid rgba(254, 44, 85, 0.2);
        border-top-color: var(--tiktok-red);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        animation: ring-spin 1.2s linear infinite;
    }

    .process-gear {
        font-size: 2.5rem;
        color: var(--tiktok-red);
        animation: gear-counter 2.4s linear infinite;
    }

    @keyframes ring-spin {
        to { transform: rotate(360deg); }
    }

    @keyframes gear-counter {
        to { transform: rotate(-360deg); }
    }

    .process-title {
        color: #fff;
        font-weight: 700;
        letter-spacing: -0.5px;
    }

    .process-title::after {
        content: '';
        animation: dots 1.5s steps(3, end) infinite;
    }

    @keyframes dots {
        0%   { content: ''; }
        33%  { content: '.'; }
        66%  { content: '..'; }
        100% { content: '...'; }
    }

    .process-steps {
        display: flex;
        justify-content: center;
        gap: 0.5rem;
        flex-wrap: wrap;
    }

    .p-step {
        padding: 8px 18px;
        border-radius: 50px;
        font-size: 0.82rem;
        font-weight: 600;
        color: #555;
        background: var(--tiktok-light-gray);
        transition: all 0.4s ease;
    }

    .p-step.active {
        color: #fff;
        background: var(--tiktok-red);
        box-shadow: 0 0 20px rgba(254, 44, 85, 0.4);
        animation: step-pulse 1s ease-in-out infinite;
    }

    .p-step.done {
        color: #22c55e;
        background: rgba(34, 197, 94, 0.15);
    }

    @keyframes step-pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.05); }
    }

    /* Upload Progress Animation */
    #uploadOverlay {
        position: absolute;
        inset: 0;
        background: rgba(10, 10, 10, 0.95);
        border-radius: 24px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 1rem;
        z-index: 10;
        animation: overlay-in 0.4s ease;
    }

    @keyframes overlay-in {
        from { opacity: 0; transform: scale(0.95); }
        to { opacity: 1; transform: scale(1); }
    }

    .upload-ring-container {
        position: relative;
        width: 120px;
        height: 120px;
    }

    .upload-ring-svg {
        width: 100%;
        height: 100%;
        transform: rotate(-90deg);
    }

    .upload-ring-bg {
        fill: none;
        stroke: var(--tiktok-light-gray);
        stroke-width: 6;
    }

    .upload-ring-fill {
        fill: none;
        stroke: var(--tiktok-red);
        stroke-width: 6;
        stroke-linecap: round;
        stroke-dasharray: 339.292;
        stroke-dashoffset: 339.292;
        transition: stroke-dashoffset 0.3s ease;
        filter: drop-shadow(0 0 8px rgba(254, 44, 85, 0.5));
    }

    .upload-ring-percent {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.6rem;
        font-weight: 800;
        color: #fff;
    }

    .upload-file-info {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #bbb;
        font-size: 0.9rem;
        max-width: 250px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .upload-file-info i {
        color: var(--tiktok-red);
        font-size: 1.1rem;
    }

    .upload-status {
        color: #888;
        font-size: 0.85rem;
        animation: status-pulse 1.5s ease-in-out infinite;
    }

    @keyframes status-pulse {
        0%, 100% { opacity: 0.5; }
        50% { opacity: 1; }
    }

    /* Floating particles */
    .upload-particles {
        position: absolute;
        inset: 0;
        pointer-events: none;
        overflow: hidden;
        border-radius: 24px;
    }

    .upload-particle {
        position: absolute;
        width: 4px;
        height: 4px;
        background: var(--tiktok-red);
        border-radius: 50%;
        animation: particle-float 2s ease-in-out infinite;
    }

    @keyframes particle-float {
        0% { transform: translateY(100%) scale(0); opacity: 0; }
        30% { opacity: 1; }
        100% { transform: translateY(-100%) scale(1.5); opacity: 0; }
    }
</style>
@endsection

@section('content')
<div class="container py-5">
    {{-- Hero Section --}}
    <div class="text-center mb-5">
        <img src="/images/logo.jpg" alt="Unggah Tik HD" style="width:100px;height:100px;border-radius:50%;object-fit:cover;border:3px solid #FE2C55;margin-bottom:1rem;box-shadow:0 0 30px rgba(254,44,85,0.3);">
        <h1 class="hero-title">
            Unggah <span class="highlight">Tik HD</span>
        </h1>
        <p class="hero-desc mx-auto">
            Upload video HD ke TikTok tanpa blur. Dijernihkan, di-upscale, dan dioptimasi otomatis.
            <br><small style="color:#FE2C55;font-weight:600">BY M Saeful</small>
        </p>
    </div>

    {{-- Step Indicator --}}
    <div class="step-indicator">
        <div class="step active" id="step1">
            <i class="bi bi-cloud-upload"></i> Upload
        </div>
        <div class="step-connector" id="conn1"></div>
        <div class="step" id="step2">
            <i class="bi bi-info-circle"></i> Info Video
        </div>
        <div class="step-connector" id="conn2"></div>
        <div class="step" id="step3">
            <i class="bi bi-gear"></i> Optimasi
        </div>
        <div class="step-connector" id="conn3"></div>
        <div class="step" id="step4">
            <i class="bi bi-check-circle"></i> Selesai
        </div>
    </div>

    {{-- Upload Section --}}
    <div id="uploadSection">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="upload-zone" id="dropZone">
                    <i class="bi bi-cloud-arrow-up upload-icon"></i>
                    <h3 class="mb-3" style="color:#fff">Drag & Drop Video Anda</h3>
                    <p class="mb-4" style="color:#bbb">atau klik untuk memilih file</p>
                    <p class="small mb-4" style="color:#ddd">
                        Format: .mp4, .mov, .avi &bull; Maksimal 500MB
                    </p>
                    <input type="file" id="videoInput" accept=".mp4,.mov,.avi" hidden>
                    <button class="btn btn-tiktok" id="btnSelectFile">
                        <i class="bi bi-upload"></i> Pilih Video
                    </button>

                    {{-- Upload Progress Overlay (hidden by default) --}}
                    <div id="uploadOverlay" style="display:none">
                        <div class="upload-ring-container">
                            <svg class="upload-ring-svg" viewBox="0 0 120 120">
                                <circle class="upload-ring-bg" cx="60" cy="60" r="54"/>
                                <circle class="upload-ring-fill" id="uploadRingFill" cx="60" cy="60" r="54"/>
                            </svg>
                            <div class="upload-ring-percent" id="uploadPercent">0%</div>
                        </div>
                        <div class="upload-file-info">
                            <i class="bi bi-file-earmark-play-fill"></i>
                            <span id="uploadFileName">-</span>
                        </div>
                        <div class="upload-status" id="uploadStatus">Mengupload video...</div>
                        <div class="upload-particles" id="uploadParticles"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Video Info Section --}}
    <div id="videoInfoSection">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card-custom p-4">
                    <div class="d-flex align-items-center mb-4">
                        <div class="rounded-circle me-3 d-flex align-items-center justify-content-center"
                             style="width:48px;height:48px;background:rgba(254,44,85,0.15)">
                            <i class="bi bi-file-earmark-play-fill text-danger fs-4"></i>
                        </div>
                        <div>
                            <h5 class="mb-0" id="videoName">-</h5>
                            <small class="text-muted">File terpilih</small>
                        </div>
                        <button class="btn btn-sm btn-outline-light ms-auto rounded-pill" id="btnChangeFile">
                            <i class="bi bi-arrow-left me-1"></i> Ganti
                        </button>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-sm-4">
                            <div class="info-box text-center">
                                <div class="info-label">Durasi</div>
                                <div class="info-value" id="videoDuration">-</div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="info-box text-center">
                                <div class="info-label">Resolusi</div>
                                <div class="info-value" id="videoResolution">-</div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="info-box text-center">
                                <div class="info-label">Ukuran</div>
                                <div class="info-value" id="videoSize">-</div>
                            </div>
                        </div>
                    </div>

                    <div class="text-center">
                        <button class="btn btn-tiktok btn-lg" id="btnOptimize">
                            <i class="bi bi-magic me-2"></i> Optimalkan Video
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Processing Section --}}
    <div id="processingSection">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card-custom p-5 text-center">
                    {{-- Animated Icon --}}
                    <div class="mb-4">
                        <div class="process-icon-ring">
                            <i class="bi bi-gear-fill process-gear"></i>
                        </div>
                    </div>

                    <h3 class="mb-2 process-title">Mengoptimalkan Video</h3>
                    <p class="mb-4" id="progressText" style="color:#bbb">
                        Menganalisis video...
                    </p>

                    {{-- Progress Bar --}}
                    <div class="progress-custom mx-auto mb-4" style="max-width:400px">
                        <div class="progress-bar" id="progressBar" style="width:0%"></div>
                    </div>

                    {{-- Animated Steps --}}
                    <div class="process-steps" id="processSteps">
                        <div class="p-step active" id="pStep1">
                            <i class="bi bi-search"></i> Analisis
                        </div>
                        <div class="p-step" id="pStep2">
                            <i class="bi bi-gear"></i> Encode
                        </div>
                        <div class="p-step" id="pStep3">
                            <i class="bi bi-lightning"></i> Optimize
                        </div>
                        <div class="p-step" id="pStep4">
                            <i class="bi bi-check-circle"></i> Selesai
                        </div>
                    </div>

                    {{-- Percentage --}}
                    <div class="mt-3" style="font-size:2.5rem;font-weight:800;color:var(--tiktok-red)" id="progressPercent">0%</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Result Section --}}
    <div id="resultSection">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card-custom p-4">
                    {{-- Success Header --}}
                    <div class="text-center mb-4">
                        <div class="rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center"
                             style="width:80px;height:80px;background:rgba(34,197,94,0.15)">
                            <i class="bi bi-check-circle-fill" style="font-size:3rem;color:#22c55e"></i>
                        </div>
                        <h3 class="mb-2">Video Berhasil Dioptimalkan!</h3>
                        <p class="text-muted">Video Anda siap diupload ke TikTok dengan kualitas terbaik.</p>
                    </div>

                    {{-- Video Preview --}}
                    <div class="mb-4 text-center">
                        <video id="videoPreview" controls playsinline
                               style="max-width:100%;max-height:500px;border-radius:16px;background:#000">
                            Browser tidak mendukung preview video.
                        </video>
                    </div>

                    {{-- Comparison Stats --}}
                    <div class="stats-grid mb-4">
                        <div class="stat-card">
                            <div class="stat-value" style="color:#ef4444" id="resultOriginalSize">-</div>
                            <div class="stat-label">Ukuran Asli</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value" style="color:#22c55e" id="resultOptimizedSize">-</div>
                            <div class="stat-label">Ukuran Optimasi</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value" style="color:var(--tiktok-red)" id="resultSavings">-</div>
                            <div class="stat-label">Penghematan</div>
                        </div>
                    </div>

                    {{-- Video Details --}}
                    <div class="row g-3 mb-4">
                        <div class="col-6">
                            <div class="info-box">
                                <div class="info-label">Durasi</div>
                                <div class="info-value" id="resultDuration">-</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="info-box">
                                <div class="info-label">Resolusi</div>
                                <div class="info-value" id="resultResolution">-</div>
                            </div>
                        </div>
                    </div>

                    {{-- FFmpeg Parameters Info --}}
                    <div class="info-box mb-4" style="background:rgba(254,44,85,0.05);border-color:rgba(254,44,85,0.2)">
                        <div class="d-flex align-items-center mb-3">
                            <i class="bi bi-info-circle-fill text-danger me-2"></i>
                            <strong style="font-size:0.95rem">Parameter Optimasi TikTok</strong>
                        </div>
                        <div class="row g-2">
                            <div class="col-6 col-md-4">
                                <div class="d-flex align-items-center gap-1">
                                    <span style="color:#888;font-size:0.75rem">Codec</span>
                                </div>
                                <div style="color:#fff;font-weight:600;font-size:0.85rem">H.264 (Copy)</div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="d-flex align-items-center gap-1">
                                    <span style="color:#888;font-size:0.75rem">Audio</span>
                                </div>
                                <div style="color:#fff;font-weight:600;font-size:0.85rem">AAC (Copy)</div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="d-flex align-items-center gap-1">
                                    <span style="color:#888;font-size:0.75rem">FPS</span>
                                </div>
                                <div style="color:#fff;font-weight:600;font-size:0.85rem">Tetap Asli</div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="d-flex align-items-center gap-1">
                                    <span style="color:#888;font-size:0.75rem">Quality</span>
                                </div>
                                <div style="color:#fff;font-weight:600;font-size:0.85rem">100% Asli</div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="d-flex align-items-center gap-1">
                                    <span style="color:#888;font-size:0.75rem">Resolusi</span>
                                </div>
                                <div style="color:#fff;font-weight:600;font-size:0.85rem">Tetap Asli</div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="d-flex align-items-center gap-1">
                                    <span style="color:#888;font-size:0.75rem">Method</span>
                                </div>
                                <div style="color:#22c55e;font-weight:600;font-size:0.85rem">No Compress</div>
                            </div>
                        </div>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="d-flex gap-3 justify-content-center flex-wrap">
                        <a href="#" class="btn btn-tiktok btn-lg" id="btnDownload">
                            <i class="bi bi-download me-2"></i> Download Video
                        </a>
                        <button class="btn btn-outline-tiktok btn-lg" id="btnNewVideo">
                            <i class="bi bi-plus-circle me-2"></i> Upload Video Baru
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Elements
    const dropZone = document.getElementById('dropZone');
    const videoInput = document.getElementById('videoInput');
    const btnSelectFile = document.getElementById('btnSelectFile');
    const btnChangeFile = document.getElementById('btnChangeFile');
    const btnOptimize = document.getElementById('btnOptimize');
    const btnNewVideo = document.getElementById('btnNewVideo');
    const btnDownload = document.getElementById('btnDownload');

    const uploadSection = document.getElementById('uploadSection');
    const videoInfoSection = document.getElementById('videoInfoSection');
    const processingSection = document.getElementById('processingSection');
    const resultSection = document.getElementById('resultSection');

    let currentVideoId = null;

    // CSRF Token setup
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    // Show specific section
    function showSection(section) {
        [uploadSection, videoInfoSection, processingSection, resultSection].forEach(s => s.style.display = 'none');
        section.style.display = 'block';
    }

    // Update step indicator
    function setStep(num) {
        for (let i = 1; i <= 4; i++) {
            const step = document.getElementById('step' + i);
            const conn = document.getElementById('conn' + (i - 1));
            step.classList.remove('active', 'completed');
            if (conn) conn.classList.remove('active');

            if (i < num) {
                step.classList.add('completed');
                if (conn) conn.classList.add('active');
            } else if (i === num) {
                step.classList.add('active');
                if (conn) conn.classList.add('active');
            }
        }
    }

    // Format file size
    function formatSize(bytes) {
        const units = ['B', 'KB', 'MB', 'GB'];
        let i = 0;
        while (bytes >= 1024 && i < units.length - 1) {
            bytes /= 1024;
            i++;
        }
        return bytes.toFixed(2) + ' ' + units[i];
    }

    // Upload video — animated progress with real upload tracking
    async function uploadVideo(file) {
        const formData = new FormData();
        formData.append('video', file);

        // Show upload overlay
        const overlay = document.getElementById('uploadOverlay');
        const ringFill = document.getElementById('uploadRingFill');
        const percentEl = document.getElementById('uploadPercent');
        const fileNameEl = document.getElementById('uploadFileName');
        const statusEl = document.getElementById('uploadStatus');
        const particlesEl = document.getElementById('uploadParticles');

        overlay.style.display = 'flex';
        fileNameEl.textContent = file.name;

        // Spawn floating particles
        particlesEl.innerHTML = '';
        for (let i = 0; i < 15; i++) {
            const p = document.createElement('div');
            p.className = 'upload-particle';
            p.style.left = Math.random() * 100 + '%';
            p.style.animationDelay = Math.random() * 2 + 's';
            p.style.animationDuration = (1.5 + Math.random() * 1.5) + 's';
            particlesEl.appendChild(p);
        }

        // SVG ring circumference
        const circumference = 2 * Math.PI * 54; // r=54

        function setProgress(pct) {
            const offset = circumference - (pct / 100) * circumference;
            ringFill.style.strokeDashoffset = offset;
            percentEl.textContent = Math.round(pct) + '%';
        }

        // Use XMLHttpRequest for real upload progress
        return new Promise((resolve) => {
            const xhr = new XMLHttpRequest();

            xhr.upload.addEventListener('progress', (e) => {
                if (e.lengthComputable) {
                    const pct = (e.loaded / e.total) * 100;
                    setProgress(pct);

                    // Update status text based on progress
                    if (pct < 30) statusEl.textContent = 'Mengupload video...';
                    else if (pct < 70) statusEl.textContent = 'Mengirim data...';
                    else if (pct < 95) statusEl.textContent = 'Hampir selesai...';
                    else statusEl.textContent = 'Memproses di server...';
                }
            });

            xhr.addEventListener('load', () => {
                if (xhr.status === 200) {
                    const data = JSON.parse(xhr.responseText);
                    if (data.success) {
                        setProgress(100);
                        statusEl.textContent = 'Upload berhasil!';

                        currentVideoId = data.video.id;
                        document.getElementById('videoName').textContent = data.video.name;
                        document.getElementById('videoDuration').textContent = data.video.duration;
                        document.getElementById('videoResolution').textContent = data.video.resolution;
                        document.getElementById('videoSize').textContent = data.video.size;

                        setTimeout(() => {
                            overlay.style.display = 'none';
                            showSection(videoInfoSection);
                            setStep(2);
                        }, 600);
                    } else {
                        overlay.style.display = 'none';
                        alert('Error: ' + (data.message || 'Gagal mengupload video.'));
                    }
                } else {
                    overlay.style.display = 'none';
                    alert('Upload gagal. Coba lagi.');
                }
                resolve();
            });

            xhr.addEventListener('error', () => {
                overlay.style.display = 'none';
                alert('Terjadi kesalahan saat mengupload video.');
                resolve();
            });

            xhr.open('POST', '{{ route("video.upload") }}');
            xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.send(formData);
        });
    }

    // Optimize video — animated progress stages
    async function optimizeVideo() {
        if (!currentVideoId) return;

        showSection(processingSection);
        setStep(3);
        btnOptimize.disabled = true;

        const progressBar = document.getElementById('progressBar');
        const progressText = document.getElementById('progressText');
        const progressPercent = document.getElementById('progressPercent');

        // Reset steps
        for (let i = 1; i <= 4; i++) {
            const s = document.getElementById('pStep' + i);
            s.classList.remove('active', 'done');
        }

        // Animated progress stages
        function setPStep(num) {
            for (let i = 1; i <= 4; i++) {
                const s = document.getElementById('pStep' + i);
                s.classList.remove('active', 'done');
                if (i < num) s.classList.add('done');
                else if (i === num) s.classList.add('active');
            }
        }

        function animatePercent(target, duration) {
            const start = parseInt(progressPercent.textContent) || 0;
            const startTime = Date.now();
            const tick = () => {
                const elapsed = Date.now() - startTime;
                const p = Math.min(elapsed / duration, 1);
                const current = Math.round(start + (target - start) * p);
                progressPercent.textContent = current + '%';
                progressBar.style.width = current + '%';
                if (p < 1) requestAnimationFrame(tick);
            };
            tick();
        }

        // Stage 1: Analisis
        setPStep(1);
        progressText.textContent = 'Menganalisis codec dan resolusi...';
        animatePercent(25, 800);

        await new Promise(r => setTimeout(r, 1000));

        // Stage 2: Encode (start API call)
        setPStep(2);
        progressText.textContent = 'Encoding H.264 High Profile...';
        animatePercent(50, 600);

        try {
            const res = await fetch(`/optimize/${currentVideoId}`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            });
            const data = await res.json();

            if (data.success) {
                // Stage 3: Optimize
                setPStep(3);
                progressText.textContent = 'Mengoptimalkan untuk TikTok...';
                animatePercent(85, 500);

                await new Promise(r => setTimeout(r, 600));

                // Stage 4: Selesai
                setPStep(4);
                progressText.textContent = 'Video siap diupload!';
                animatePercent(100, 400);

                document.getElementById('resultOriginalSize').textContent = data.video.original_size;
                document.getElementById('resultOptimizedSize').textContent = data.video.optimized_size;
                document.getElementById('resultSavings').textContent = data.video.savings_percent + '%';
                document.getElementById('resultDuration').textContent = data.video.duration;
                document.getElementById('resultResolution').textContent = data.video.resolution;
                btnDownload.href = `/download/${currentVideoId}`;

                const videoPreview = document.getElementById('videoPreview');
                videoPreview.src = `/stream/${currentVideoId}`;
                videoPreview.load();

                await new Promise(r => setTimeout(r, 800));
                showSection(resultSection);
                setStep(4);
            } else {
                alert(data.message || 'Gagal mengoptimalkan video.');
                showSection(videoInfoSection);
                setStep(2);
            }
        } catch (err) {
            alert('Terjadi kesalahan.');
            showSection(videoInfoSection);
            setStep(2);
        } finally {
            btnOptimize.disabled = false;
        }
    }

    // Event Listeners
    btnSelectFile.addEventListener('click', () => videoInput.click());

    videoInput.addEventListener('change', (e) => {
        if (e.target.files.length > 0) {
            uploadVideo(e.target.files[0]);
        }
    });

    // Drag & Drop
    dropZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.classList.add('drag-over');
    });

    dropZone.addEventListener('dragleave', () => {
        dropZone.classList.remove('drag-over');
    });

    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.classList.remove('drag-over');
        if (e.dataTransfer.files.length > 0) {
            uploadVideo(e.dataTransfer.files[0]);
        }
    });

    dropZone.addEventListener('click', (e) => {
        if (e.target === dropZone || e.target.closest('.upload-zone') && !e.target.closest('button')) {
            videoInput.click();
        }
    });

    btnChangeFile.addEventListener('click', () => {
        showSection(uploadSection);
        setStep(1);
        currentVideoId = null;
        videoInput.value = '';
    });

    btnOptimize.addEventListener('click', optimizeVideo);

    btnNewVideo.addEventListener('click', () => {
        showSection(uploadSection);
        setStep(1);
        currentVideoId = null;
        videoInput.value = '';
        // Pause and reset preview
        const vp = document.getElementById('videoPreview');
        vp.pause();
        vp.removeAttribute('src');
        vp.load();
    });
});
</script>
@endsection
