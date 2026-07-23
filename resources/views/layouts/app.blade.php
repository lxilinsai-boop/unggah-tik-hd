<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Unggah Tik HD')</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --tiktok-red: #FE2C55;
            --tiktok-dark: #121212;
            --tiktok-darker: #0a0a0a;
            --tiktok-gray: #1e1e1e;
            --tiktok-light-gray: #2a2a2a;
            --tiktok-text: #ffffff;
            --tiktok-text-muted: #c0c0c0;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--tiktok-darker);
            color: var(--tiktok-text);
            min-height: 100vh;
        }

        /* Navbar */
        .navbar-custom {
            background: rgba(18, 18, 18, 0.95);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            padding: 1rem 0;
        }

        .navbar-brand {
            font-weight: 800;
            font-size: 1.4rem;
            color: var(--tiktok-text) !important;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }

        .navbar-brand .logo-icon {
            width: 36px;
            height: 36px;
            background: var(--tiktok-red);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        /* Cards */
        .card-custom {
            background: var(--tiktok-gray);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 20px;
            transition: all 0.3s ease;
        }

        .card-custom:hover {
            border-color: rgba(254, 44, 85, 0.3);
            box-shadow: 0 8px 32px rgba(254, 44, 85, 0.1);
        }

        /* Buttons */
        .btn-tiktok {
            background: var(--tiktok-red);
            color: white;
            border: none;
            border-radius: 12px;
            padding: 14px 32px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-tiktok:hover {
            background: #e6254c;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(254, 44, 85, 0.4);
            color: white;
        }

        .btn-tiktok:disabled {
            opacity: 0.6;
            transform: none;
            box-shadow: none;
        }

        .btn-outline-tiktok {
            background: transparent;
            color: var(--tiktok-red);
            border: 2px solid var(--tiktok-red);
            border-radius: 12px;
            padding: 12px 28px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-outline-tiktok:hover {
            background: var(--tiktok-red);
            color: white;
            transform: translateY(-2px);
        }

        /* Upload Zone */
        .upload-zone {
            border: 2px dashed rgba(255, 255, 255, 0.15);
            border-radius: 24px;
            padding: 60px 40px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            background: rgba(255, 255, 255, 0.02);
            position: relative;
        }

        .upload-zone:hover,
        .upload-zone.drag-over {
            border-color: var(--tiktok-red);
            background: rgba(254, 44, 85, 0.05);
        }

        .upload-zone .upload-icon {
            font-size: 4rem;
            color: var(--tiktok-red);
            margin-bottom: 1.5rem;
            display: block;
        }

        /* Progress Bar */
        .progress-custom {
            height: 8px;
            border-radius: 4px;
            background: var(--tiktok-light-gray);
            overflow: hidden;
        }

        .progress-custom .progress-bar {
            background: linear-gradient(90deg, var(--tiktok-red), #ff6b8a);
            border-radius: 4px;
            transition: width 0.5s ease;
        }

        /* Status Badge */
        .badge-status {
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .badge-uploaded { background: rgba(59, 130, 246, 0.2); color: #60a5fa; }
        .badge-processing { background: rgba(251, 191, 36, 0.2); color: #fbbf24; }
        .badge-completed { background: rgba(34, 197, 94, 0.2); color: #22c55e; }
        .badge-failed { background: rgba(239, 68, 68, 0.2); color: #ef4444; }

        /* Info Box */
        .info-box {
            background: var(--tiktok-light-gray);
            border-radius: 16px;
            padding: 20px;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        .info-box .info-label {
            font-size: 0.8rem;
            color: var(--tiktok-text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }

        .info-box .info-value {
            font-size: 1.2rem;
            font-weight: 700;
        }

        /* Spinning animation */
        .spin {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        /* Pulse animation */
        .pulse {
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        /* Hero section */
        .hero-title {
            font-size: 3rem;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 1rem;
        }

        .hero-title .highlight {
            color: var(--tiktok-red);
        }

        .hero-desc {
            font-size: 1.15rem;
            color: var(--tiktok-text-muted);
            max-width: 500px;
            margin: 0 auto 2rem;
            line-height: 1.6;
        }

        /* Steps indicator */
        .step-indicator {
            display: flex;
            justify-content: center;
            gap: 0;
            margin-bottom: 3rem;
        }

        .step {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 8px 20px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--tiktok-text-muted);
            transition: all 0.3s;
        }

        .step.active {
            color: white;
            background: var(--tiktok-red);
        }

        .step.completed {
            color: #22c55e;
        }

        .step-connector {
            width: 40px;
            height: 2px;
            background: var(--tiktok-light-gray);
            align-self: center;
        }

        .step-connector.active {
            background: var(--tiktok-red);
        }

        /* Footer */
        footer {
            background: var(--tiktok-dark);
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            padding: 2rem 0;
            margin-top: 4rem;
        }

        /* Toast Notification */
        .toast-custom {
            background: var(--tiktok-gray);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: white;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero-title { font-size: 2rem; }
            .upload-zone { padding: 40px 20px; }
            .step-indicator { flex-wrap: wrap; gap: 0.5rem; }
            .step-connector { display: none; }
        }

        /* Result Section */
        .result-section {
            display: none;
        }

        .comparison-bar {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin: 1rem 0;
        }

        .comparison-bar .bar {
            flex: 1;
            height: 12px;
            border-radius: 6px;
            background: var(--tiktok-light-gray);
            overflow: hidden;
            position: relative;
        }

        .comparison-bar .bar-fill {
            height: 100%;
            border-radius: 6px;
            transition: width 1s ease;
        }

        .comparison-bar .bar-fill.original {
            background: #ef4444;
            width: 100%;
        }

        .comparison-bar .bar-fill.optimized {
            background: #22c55e;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .stat-card {
            background: var(--tiktok-light-gray);
            border-radius: 16px;
            padding: 24px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        .stat-card .stat-value {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 4px;
        }

        .stat-card .stat-label {
            font-size: 0.85rem;
            color: var(--tiktok-text-muted);
        }

        /* Admin table */
        .table-custom {
            color: var(--tiktok-text);
        }

        .table-custom thead th {
            background: var(--tiktok-light-gray);
            border: none;
            padding: 14px 16px;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--tiktok-text-muted);
        }

        .table-custom tbody td {
            border-color: rgba(255, 255, 255, 0.05);
            padding: 14px 16px;
            vertical-align: middle;
        }

        .table-custom tbody tr:hover {
            background: rgba(255, 255, 255, 0.02);
        }

        /* Hide sections by default */
        #uploadSection { display: block; }
        #videoInfoSection { display: none; }
        #processingSection { display: none; }
        #resultSection { display: none; }
    </style>
    @yield('styles')
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar-custom">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <a href="{{ route('home') }}" class="navbar-brand">
                    <img src="/images/logo.jpg" alt="Unggah Tik HD" style="width:40px;height:40px;border-radius:50%;object-fit:cover;border:2px solid #FE2C55;">
                    Unggah Tik HD
                </a>
                <div class="d-flex gap-3">
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-sm btn-outline-light rounded-pill px-3">
                        <i class="bi bi-bar-chart-fill me-1"></i> Dashboard
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Content -->
    <main>
        @yield('content')
    </main>

    <!-- Footer -->
    <footer>
        <div class="container text-center">
            <p class="mb-0" style="color:#999">
                <i class="bi bi-tiktok me-1"></i>
                <strong>Unggah Tik HD</strong> &copy; {{ date('Y') }} — Video HD anti blur saat upload TikTok.
                <br><small class="mt-1 d-inline-block" style="color:#FE2C55">BY M Saeful</small>
            </p>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    @yield('scripts')
</body>
</html>
