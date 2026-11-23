<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'RokuONE - Dashboard Biro Keuangan & BMN')</title>
    
    <!-- Bootstrap 5.3 & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/exploded-budget.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/pie-visual-v2.css') }}">

    <style>
        :root {
            --app-bg: #0f172a;
            --app-card: #1e293b;
            --app-border: #334155;
            --app-accent: #f97316;
        }
        [data-bs-theme="light"] {
            --app-bg: #f8fafc;
            --app-card: #ffffff;
            --app-border: #e2e8f0;
            --app-accent: #ea580c;
        }
        body {
            background-color: var(--app-bg);
            color: var(--bs-body-color);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }
        .navbar-brand img {
            height: 42px;
            object-fit: contain;
        }
        .badge-role-admin { background-color: #dc2626; color: white; }
        .badge-role-operator { background-color: #ea580c; color: white; }
        .badge-role-viewer { background-color: #2563eb; color: white; }
        .stat-card {
            background: var(--app-card);
            border: 1px solid var(--app-border);
            border-radius: 12px;
            padding: 1.25rem;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.12);
        }
        .sidebar-nav .nav-link {
            color: var(--bs-body-color);
            border-radius: 8px;
            padding: 0.65rem 1rem;
            margin-bottom: 0.25rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 500;
        }
        .sidebar-nav .nav-link:hover {
            background-color: rgba(249, 115, 22, 0.1);
            color: var(--app-accent);
        }
        .sidebar-nav .nav-link.active {
            background-color: var(--app-accent);
            color: #ffffff !important;
        }
        .card-custom {
            background: var(--app-card);
            border: 1px solid var(--app-border);
            border-radius: 12px;
        }
        .table-custom {
            --bs-table-bg: transparent;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg border-bottom border-secondary-subtle px-3 py-2" style="background-color: var(--app-card);">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('dashboard') }}">
                <img src="{{ asset('assets/img/logo-kemendespdt.png') }}" alt="Logo" onerror="this.style.display='none'">
                <div>
                    <div class="fw-bold fs-6 lh-sm text-uppercase">Biro Keuangan & BMN</div>
                    <div class="small text-secondary" style="font-size: 0.75rem;">ROKUONE • SISTEM PELAPORAN ANGGARAN</div>
                </div>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navContent">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navContent">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active fw-semibold' : '' }}" href="{{ route('dashboard') }}">
                            <i class="bi bi-speedometer2 me-1"></i> Dashboard
                        </a>
                    </li>
                    @auth
                        @if(Auth::user()->canInput())
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('import.*') ? 'active fw-semibold' : '' }}" href="{{ route('import.index') }}">
                                    <i class="bi bi-cloud-arrow-up-fill me-1"></i> Input / Kelola Data
                                </a>
                            </li>
                        @endif
                    @endauth
                </ul>

                <div class="d-flex align-items-center gap-3">
                    <!-- Theme toggle -->
                    <button class="btn btn-sm btn-outline-secondary" id="themeToggle" type="button" title="Ganti Mode Gelap/Terang">
                        <i class="bi bi-moon-stars-fill" id="themeIcon"></i>
                    </button>

                    <!-- Auth info / Login button -->
                    @auth
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle fs-6"></i>
                                <span>{{ Auth::user()->name }}</span>
                                <span class="badge badge-role-{{ Auth::user()->role }} text-uppercase" style="font-size: 0.65rem;">
                                    {{ Auth::user()->role }}
                                </span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow">
                                <li class="dropdown-header">Hak Akses: <strong>{{ ucfirst(Auth::user()->role) }}</strong></li>
                                @if(Auth::user()->canInput())
                                    <li><a class="dropdown-item" href="{{ route('import.index') }}"><i class="bi bi-upload me-2"></i>Input / Unggah Excel</a></li>
                                @else
                                    <li><span class="dropdown-item-text text-muted small"><i class="bi bi-eye me-2"></i>Hanya Membaca Data</span></li>
                                @endif
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button class="dropdown-item text-danger" type="submit">
                                            <i class="bi bi-box-arrow-right me-2"></i> Keluar
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-sm btn-primary">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk (Login)
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <!-- Flash message alerts -->
    <div class="container-fluid px-4 pt-3">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <div>{{ session('success') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if(session('info'))
            <div class="alert alert-info alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-info-circle-fill fs-5"></i>
                <div>{{ session('info') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if(session('error') || $errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    <strong>Perhatian:</strong>
                </div>
                <ul class="mb-0 ps-3">
                    @if(session('error')) <li>{{ session('error') }}</li> @endif
                    @foreach($errors->all() as $err) <li>{{ $err }}</li> @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
    </div>

    <!-- Main Content -->
    <main class="flex-grow-1 px-4 py-3">
        @yield('content')
    </main>

    <footer class="border-top border-secondary-subtle py-3 text-center text-secondary small" style="background-color: var(--app-card);">
        <div class="container-fluid">
            <span>RokuONE Laravel v1.0 • Biro Keuangan dan Pengelolaan BMN • SQLite Database Storage</span>
        </div>
    </footer>

    <!-- Bootstrap Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Dark / Light Theme logic
        const toggleBtn = document.getElementById('themeToggle');
        const themeIcon = document.getElementById('themeIcon');
        const html = document.documentElement;

        const savedTheme = localStorage.getItem('rokuone_theme') || 'dark';
        setTheme(savedTheme);

        toggleBtn.addEventListener('click', () => {
            const current = html.getAttribute('data-bs-theme');
            const next = current === 'dark' ? 'light' : 'dark';
            setTheme(next);
        });

        function setTheme(theme) {
            html.setAttribute('data-bs-theme', theme);
            localStorage.setItem('rokuone_theme', theme);
            if (theme === 'dark') {
                themeIcon.className = 'bi bi-moon-stars-fill';
            } else {
                themeIcon.className = 'bi bi-sun-fill';
            }
        }
    </script>
    @stack('scripts')
</body>
</html>
