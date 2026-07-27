<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Unggah Tik HD — Video Anti Blur</title>
    <script src="https://cdn.jsdelivr.net/npm/@ffmpeg/ffmpeg@0.11.6/dist/ffmpeg.min.js"></script>
    <style>
        :root {
            --cyan: #00f0ff;
            --purple: #b026ff;
            --green: #00ff66;
            --red: #ff0050;
            --glass: rgba(15, 20, 35, 0.6);
            --text: #ffffff;
            --muted: #8b9bb4;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; -webkit-tap-highlight-color: transparent; }
        body { background-color: #050814; color: var(--text); min-height: 100vh; display: flex; justify-content: center; align-items: flex-start; padding: 20px; overflow-x: hidden; }
        body::before, body::after { content: ''; position: fixed; width: 300px; height: 300px; border-radius: 50%; filter: blur(100px); opacity: 0.4; z-index: 0; animation: floatOrb 10s infinite alternate ease-in-out; }
        body::before { background: var(--purple); top: 10%; left: -100px; }
        body::after { background: var(--cyan); bottom: 10%; right: -100px; animation-delay: -5s; }
        @keyframes floatOrb { 0% { transform: translateY(0) scale(1); } 100% { transform: translateY(50px) scale(1.2); } }

        .container { width: 100%; max-width: 450px; margin-top: 10px; display: flex; flex-direction: column; gap: 18px; z-index: 1; }

        /* Header */
        .header { text-align: center; margin-bottom: 5px; }
        .logo-img { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 3px solid var(--cyan); box-shadow: 0 0 20px rgba(0,240,255,0.4); margin-bottom: 8px; }
        .yz-logo { font-size: 2.4rem; font-weight: 900; font-style: italic; background: linear-gradient(135deg, var(--cyan), var(--purple)); -webkit-background-clip: text; background-clip: text; color: transparent; filter: drop-shadow(0 0 12px rgba(176,38,255,0.7)); letter-spacing: 2px; }
        .yz-creator { font-size: 0.9rem; color: var(--cyan); font-weight: 600; letter-spacing: 1px; text-shadow: 0 0 8px rgba(0,240,255,0.5); }

        /* Social */
        .social-box { display: flex; gap: 10px; margin-top: 5px; }
        .social-btn { flex: 1; padding: 10px; border-radius: 12px; text-decoration: none; color: #fff; font-weight: 600; font-size: 0.85rem; display: flex; align-items: center; justify-content: center; gap: 8px; transition: 0.3s; border: none; cursor: pointer; }
        .btn-tiktok { background: linear-gradient(45deg, #000, #252525); border: 1px solid rgba(255,255,255,0.1); box-shadow: 0 0 10px rgba(255,0,80,0.3); }
        .btn-telegram { background: linear-gradient(45deg, #0088cc, #00aaff); box-shadow: 0 0 10px rgba(0,136,204,0.4); }

        /* Engine Status */
        .engine-status { display: flex; align-items: center; justify-content: center; gap: 10px; font-size: 0.9rem; color: var(--green); text-shadow: 0 0 10px rgba(0,255,102,0.4); font-weight: 600; }

        /* Upload Card */
        .upload-card { background: var(--glass); backdrop-filter: blur(16px); border-radius: 16px; padding: 20px; text-align: center; border: 1px solid rgba(0,240,255,0.2); box-shadow: inset 0 0 20px rgba(0,240,255,0.05); }
        .upload-btn-wrapper { position: relative; overflow: hidden; display: inline-block; width: 100%; }
        .upload-btn { border: 1.5px solid var(--cyan); background: rgba(0,240,255,0.05); color: var(--text); padding: 16px; width: 100%; border-radius: 12px; font-size: 1rem; font-weight: 600; box-shadow: 0 0 15px rgba(0,240,255,0.15); display: flex; align-items: center; justify-content: center; gap: 10px; cursor: pointer; }
        .upload-btn-wrapper input[type=file] { position: absolute; left: 0; top: 0; opacity: 0; cursor: pointer; height: 100%; width: 100%; }

        #videoPreviewContainer { display: none; margin-top: 15px; animation: fadeIn 0.4s; }
        video { width: 100%; border-radius: 10px; border: 1px solid rgba(255,255,255,0.1); background: #000; }
        .video-data { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 12px; font-size: 0.8rem; color: var(--muted); background: rgba(0,0,0,0.4); padding: 12px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.05); text-align: left; }
        .video-data span { color: #fff; font-weight: 600; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-5px); } to { opacity: 1; transform: translateY(0); } }

        /* Toggle Card */
        .toggle-card { background: var(--glass); padding: 18px 20px; border-radius: 16px; display: flex; justify-content: space-between; align-items: center; border: 1px solid rgba(0,240,255,0.3); box-shadow: inset 0 0 20px rgba(0,240,255,0.08); }
        .toggle-title { font-size: 0.95rem; font-weight: 600; }

        .switch { position: relative; display: inline-block; width: 54px; height: 30px; }
        .switch input { opacity: 0; width: 0; height: 0; }
        .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: rgba(255,255,255,0.1); transition: .4s; border-radius: 30px; border: 1px solid rgba(255,255,255,0.2); }
        .slider:before { position: absolute; content: ""; height: 22px; width: 22px; left: 3px; bottom: 3px; background-color: #fff; transition: .4s; border-radius: 50%; box-shadow: 0 0 5px rgba(0,0,0,0.5); }
        input:checked + .slider { background-color: rgba(0,240,255,0.3); border-color: var(--cyan); box-shadow: 0 0 15px rgba(0,240,255,0.3); }
        input:checked + .slider:before { transform: translateX(24px); box-shadow: 0 0 10px var(--cyan); }

        /* Process Button */
        .process-btn { background: linear-gradient(90deg, var(--green), #00cc55); color: #000; font-size: 1.1rem; font-weight: 700; border: none; padding: 18px; border-radius: 16px; cursor: pointer; box-shadow: 0 0 25px rgba(0,255,102,0.3); transition: 0.3s; width: 100%; }
        .process-btn:hover { transform: scale(1.02); box-shadow: 0 0 35px rgba(0,255,102,0.5); }
        .process-btn:disabled { background: rgba(255,255,255,0.1); color: #666; box-shadow: none; cursor: not-allowed; transform: none; border: 1px solid rgba(255,255,255,0.1); }

        /* Progress */
        .progress-container { display: none; text-align: center; }
        .progress-text { color: var(--green); font-weight: 600; margin-bottom: 8px; font-size: 0.9rem; text-shadow: 0 0 10px rgba(0,255,102,0.4); }
        progress { width: 100%; height: 8px; border-radius: 4px; overflow: hidden; -webkit-appearance: none; background: rgba(255,255,255,0.1); }
        progress::-webkit-progress-bar { background-color: transparent; }
        progress::-webkit-progress-value { background-color: var(--green); box-shadow: 0 0 10px var(--green); border-radius: 4px; }

        /* Result */
        .result-card { display: none; background: var(--glass); backdrop-filter: blur(16px); border-radius: 16px; padding: 20px; border: 1px solid rgba(0,255,102,0.3); box-shadow: inset 0 0 20px rgba(0,255,102,0.05); }
        .result-title { color: var(--green); font-weight: 700; font-size: 1.1rem; text-align: center; margin-bottom: 15px; text-shadow: 0 0 10px rgba(0,255,102,0.4); }
        .result-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 15px; }
        .result-item { text-align: center; background: rgba(0,0,0,0.3); padding: 12px 8px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.05); }
        .result-item .label { font-size: 0.7rem; color: var(--muted); text-transform: uppercase; }
        .result-item .value { font-size: 1rem; font-weight: 700; margin-top: 4px; }
        .result-item .value.red { color: var(--red); }
        .result-item .value.green { color: var(--green); }
        .result-item .value.cyan { color: var(--cyan); }

        .download-btn { background: linear-gradient(90deg, var(--cyan), #0088cc); color: #000; font-size: 1rem; font-weight: 700; border: none; padding: 14px; border-radius: 12px; cursor: pointer; box-shadow: 0 0 20px rgba(0,240,255,0.3); transition: 0.3s; width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px; text-decoration: none; }
        .download-btn:hover { transform: scale(1.02); box-shadow: 0 0 30px rgba(0,240,255,0.5); }
        .reset-btn { background: transparent; color: var(--muted); font-size: 0.85rem; border: 1px solid rgba(255,255,255,0.1); padding: 10px; border-radius: 10px; cursor: pointer; width: 100%; margin-top: 10px; transition: 0.3s; }
        .reset-btn:hover { border-color: var(--cyan); color: var(--cyan); }

        /* Video preview in result */
        .result-video { width: 100%; border-radius: 10px; border: 1px solid rgba(0,255,102,0.2); margin-bottom: 15px; background: #000; }

        /* Footer */
        .footer { text-align: center; font-size: 0.75rem; color: var(--muted); margin-top: 10px; }
        .footer strong { color: var(--cyan); }

        @media (max-width: 480px) {
            .container { padding: 0 5px; }
            .yz-logo { font-size: 2rem; }
            .result-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="container">
        {{-- Header --}}
        <div class="header">
            <img src="/images/logo.jpg" alt="Logo" class="logo-img">
            <div class="yz-logo">Unggah Tik HD</div>
            <div class="yz-creator">BY M Saeful</div>
        </div>

        {{-- Social --}}
        <div class="social-box">
            <a href="https://tiktok.com" target="_blank" class="social-btn btn-tiktok">
                <svg width="18" height="18" fill="currentColor" viewBox="0 0 448 512"><path d="M448,209.91a210.06,210.06,0,0,1-122.77-39.25V349.38A162.55,162.55,0,1,1,185,188.31V278.2a74.62,74.62,0,1,0,52.23,71.18V0l88,0a121.18,121.18,0,0,0,1.86,22.17h0A122.18,122.18,0,0,0,381,102.39a121.43,121.43,0,0,0,67,20.14Z"/></svg>
                <span>@msaeful</span>
            </a>
            <button class="social-btn btn-telegram" onclick="document.getElementById('videoInput').click()">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                Upload Video
            </button>
        </div>

        {{-- Engine Status --}}
        <div class="engine-status">
            <span>✅ Engine Ready</span>
        </div>

        {{-- Upload --}}
        <div class="upload-card">
            <div class="upload-btn-wrapper">
                <button class="upload-btn">
                    <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    Select video
                </button>
                <input type="file" id="videoInput" accept="video/mp4,video/mov,video/avi,.mp4,.mov,.avi">
            </div>
            <div id="videoPreviewContainer">
                <video id="videoPreview" controls muted></video>
                <div class="video-data">
                    <div>Size: <span id="vSize">-</span></div>
                    <div>Durasi: <span id="vDur">-</span></div>
                    <div>Resolusi: <span id="vRes">-</span></div>
                    <div>Format: <span id="vFmt">-</span></div>
                </div>
            </div>
        </div>

        {{-- Toggle: No Compress --}}
        <div class="toggle-card">
            <span class="toggle-title">🚀 No Compress HD Mode</span>
            <label class="switch">
                <input type="checkbox" id="noCompressToggle" checked>
                <span class="slider"></span>
            </label>
        </div>

        {{-- Toggle: Upscale 1080p --}}
        <div class="toggle-card">
            <span class="toggle-title">📐 Upscale 1080p</span>
            <label class="switch">
                <input type="checkbox" id="upscaleToggle" checked>
                <span class="slider"></span>
            </label>
        </div>

        {{-- Process Button --}}
        <button class="process-btn" id="btnProcess" disabled>Process Video</button>

        {{-- Progress --}}
        <div class="progress-container" id="progressSection">
            <div class="progress-text" id="progressText">Processing...</div>
            <progress id="progressBar" value="0" max="100"></progress>
        </div>

        {{-- Result --}}
        <div class="result-card" id="resultSection">
            <div class="result-title">✅ Video Berhasil Dioptimasi!</div>
            <video class="result-video" id="resultVideo" controls></video>
            <div class="result-grid">
                <div class="result-item">
                    <div class="label">Asli</div>
                    <div class="value red" id="rOrig">-</div>
                </div>
                <div class="result-item">
                    <div class="label">Hasil</div>
                    <div class="value green" id="rOpt">-</div>
                </div>
                <div class="result-item">
                    <div class="label">Resolusi</div>
                    <div class="value cyan" id="rRes">-</div>
                </div>
            </div>
            <a href="#" class="download-btn" id="btnDownload">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Download Video
            </a>
            <button class="reset-btn" id="btnReset">Upload Video Baru</button>
        </div>

        {{-- Footer --}}
        <div class="footer">
            <strong>Unggah Tik HD</strong> &copy; 2026 — Video HD anti blur saat upload TikTok
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const videoInput = document.getElementById('videoInput');
        const btnProcess = document.getElementById('btnProcess');
        const progressSection = document.getElementById('progressSection');
        const progressBar = document.getElementById('progressBar');
        const progressText = document.getElementById('progressText');
        const resultSection = document.getElementById('resultSection');
        const btnDownload = document.getElementById('btnDownload');
        const btnReset = document.getElementById('btnReset');
        let currentVideoId = null;

        // File select
        videoInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;

            // Show preview
            const url = URL.createObjectURL(file);
            document.getElementById('videoPreview').src = url;
            document.getElementById('videoPreviewContainer').style.display = 'block';
            document.getElementById('vSize').textContent = (file.size / 1024 / 1024).toFixed(2) + ' MB';
            document.getElementById('vFmt').textContent = file.name.split('.').pop().toUpperCase();

            // Upload
            uploadVideo(file);
        });

        async function uploadVideo(file) {
            btnProcess.disabled = true;
            btnProcess.textContent = 'Uploading...';

            const formData = new FormData();
            formData.append('video', file);

            try {
                const res = await fetch('/upload', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                    body: formData
                });
                const data = await res.json();

                if (data.success) {
                    currentVideoId = data.video.id;
                    document.getElementById('vDur').textContent = data.video.duration;
                    document.getElementById('vRes').textContent = data.video.resolution;
                    btnProcess.disabled = false;
                    btnProcess.textContent = 'Process Video';
                } else {
                    alert(data.message || 'Upload gagal');
                    btnProcess.textContent = 'Process Video';
                }
            } catch (err) {
                alert('Upload error');
                btnProcess.textContent = 'Process Video';
            }
        }

        // Process
        btnProcess.addEventListener('click', async function() {
            if (!currentVideoId) return;

            btnProcess.disabled = true;
            btnProcess.textContent = 'Processing...';
            progressSection.style.display = 'block';
            resultSection.style.display = 'none';

            // Animate progress
            let pct = 0;
            const interval = setInterval(() => {
                if (pct < 90) {
                    pct += Math.random() * 3;
                    progressBar.value = Math.min(pct, 90);
                    progressText.textContent = pct < 30 ? 'Menganalisis video...' : pct < 60 ? 'Encoding H.264 High...' : 'Optimasi untuk TikTok...';
                }
            }, 500);

            try {
                const noCompress = document.getElementById('noCompressToggle').checked;
                const upscale = document.getElementById('upscaleToggle').checked;

                const res = await fetch(`/optimize/${currentVideoId}`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        no_compress: noCompress,
                        upscale: upscale
                    })
                });
                const data = await res.json();

                clearInterval(interval);
                progressBar.value = 100;
                progressText.textContent = 'Selesai!';

                if (data.success) {
                    setTimeout(() => {
                        progressSection.style.display = 'none';
                        progressText.textContent = '✅ Selesai! Mengunduh...';

                        // Auto-download
                        const a = document.createElement('a');
                        a.href = `/download/${currentVideoId}`;
                        a.download = '';
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);

                        // Reset ke awal setelah3detik
                        setTimeout(() => {
                            currentVideoId = null;
                            videoInput.value = '';
                            document.getElementById('videoPreviewContainer').style.display = 'none';
                            progressSection.style.display = 'none';
                            btnProcess.disabled = true;
                            btnProcess.textContent = 'Process Video';
                        }, 3000);
                    }, 500);
                } else {
                    alert(data.message || 'Gagal optimasi');
                    btnProcess.textContent = 'Process Video';
                    btnProcess.disabled = false;
                }
            } catch (err) {
                clearInterval(interval);
                alert('Error');
                btnProcess.textContent = 'Process Video';
                btnProcess.disabled = false;
            }
        });

        // Reset
        btnReset.addEventListener('click', function() {
            currentVideoId = null;
            videoInput.value = '';
            document.getElementById('videoPreviewContainer').style.display = 'none';
            resultSection.style.display = 'none';
            progressSection.style.display = 'none';
            btnProcess.disabled = true;
            btnProcess.textContent = 'Process Video';
            document.getElementById('resultVideo').src = '';
        });
    });
    </script>
</body>
</html>
