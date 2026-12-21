<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/labsins-mark.svg') }}">
    <title>@yield('title', 'Inspeksi Inventaris Lab') · {{ config('app.name') }}</title>
    <style>
        :root {
            color-scheme: light;
            --maroon: #861d32;
            --maroon-dark: #651426;
            --ink: #262020;
            --muted: #5c5555;
            --line: #ded8d5;
            --surface: #fff;
            --canvas: #f8f6f4;
            --green: #14804a;
            --red: #b42318;
            font-family: "Segoe UI", Arial, sans-serif;
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--canvas); color: var(--ink); }
        a { color: var(--maroon-dark); }
        a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible, textarea:focus-visible { outline: 3px solid var(--maroon); outline-offset: 2px; }
        .skip-link { position: absolute; top: 8px; left: 8px; z-index: 2; min-height: 44px; display: flex; align-items: center; transform: translateY(-150%); border: 1px solid var(--line); border-radius: 4px; padding: 10px 14px; background: var(--surface); color: var(--maroon-dark); }
        .skip-link:focus { transform: translateY(0); }
        .topbar { border-bottom: 1px solid var(--line); background: var(--surface); color: var(--ink); }
        .topbar-inner { max-width: 1180px; min-height: 68px; margin: auto; padding: 12px 22px; display: flex; align-items: center; justify-content: space-between; gap: 22px; }
        .brand { display: flex; max-width: 100%; align-items: center; gap: 11px; color: var(--maroon-dark); text-decoration: none; font-family: Georgia, "Times New Roman", serif; font-size: 17px; font-weight: 700; overflow-wrap: anywhere; }
        .brand-mark { width: 42px; height: 42px; flex: 0 0 42px; }
        .brand-copy { display: block; min-width: 0; }
        .brand small { display: block; max-width: 100%; margin-top: 3px; color: var(--muted); font-family: "Segoe UI", Arial, sans-serif; font-size: 11px; font-weight: 500; overflow-wrap: anywhere; }
        .nav { display: flex; align-items: center; gap: 7px; flex-wrap: wrap; }
        .nav a, .nav button { min-height: 44px; display: inline-flex; align-items: center; border: 0; border-radius: 4px; padding: 9px 11px; background: transparent; color: var(--ink); text-decoration: none; font: inherit; font-size: 13px; cursor: pointer; }
        .nav a:hover, .nav button:hover, .nav a.active { background: #f0ece9; color: var(--maroon-dark); }
        .nav form { margin: 0; }
        .nav span { min-width: 0; max-width: 100%; min-height: 44px; display: inline-flex; align-items: center; padding: 0 8px; color: var(--muted); font-size: 13px; overflow-wrap: anywhere; }
        .page { width: min(1180px, 100%); min-width: 0; margin: 0 auto; padding: 30px 22px 48px; }
        .page-heading { display: flex; min-width: 0; align-items: flex-start; justify-content: space-between; gap: 18px; margin-bottom: 22px; }
        h1 { margin: 0; color: var(--maroon-dark); font-family: Georgia, "Times New Roman", serif; font-size: clamp(25px, 3vw, 32px); font-weight: 500; letter-spacing: -.025em; }
        h2 { margin: 0 0 15px; color: var(--maroon-dark); font-family: Georgia, "Times New Roman", serif; font-size: 19px; font-weight: 500; }
        h3 { margin: 0 0 8px; color: var(--maroon-dark); font-size: 16px; }
        p { line-height: 1.55; }
        .subtitle { margin: 7px 0 0; color: var(--muted); font-size: 14px; }
        .panel, .metric, .form-card { min-width: 0; border: 1px solid var(--line); border-radius: 5px; background: var(--surface); }
        .panel { margin-bottom: 18px; padding: 21px; }
        .metrics { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 18px; }
        .metric { padding: 18px; }
        .metric-label { color: var(--muted); font-size: 13px; }
        .metric-value { margin-top: 8px; color: var(--maroon-dark); font-size: 29px; font-weight: 750; }
        .metric-note { margin-top: 5px; color: var(--muted); font-size: 12px; }
        .progress { height: 10px; margin-top: 15px; overflow: hidden; border-radius: 999px; background: #e8eef4; }
        .progress span { display: block; height: 100%; border-radius: inherit; background: var(--green); }
        .button { display: inline-flex; min-height: 44px; align-items: center; justify-content: center; gap: 7px; border: 1px solid var(--maroon); border-radius: 4px; padding: 9px 13px; background: var(--maroon); color: #fff; text-decoration: none; font: inherit; font-size: 13px; font-weight: 650; cursor: pointer; }
        .button:hover { border-color: var(--maroon-dark); background: var(--maroon-dark); color: #fff; }
        .button.secondary { border-color: #9a8e8c; background: #fff; color: var(--maroon-dark); }
        .button.secondary:hover { background: #f8fafc; }
        .button.success { border-color: var(--green); background: var(--green); }
        .button.danger { border-color: #9a8e8c; background: #fff; color: var(--red); }
        .button:disabled { cursor: not-allowed; opacity: .6; }
        .actions { display: flex; flex-wrap: wrap; gap: 9px; }
        .filter-form, .form-grid { display: flex; align-items: end; flex-wrap: wrap; gap: 12px; }
        .field { display: grid; gap: 6px; min-width: 0; }
        .field label { color: #344054; font-size: 13px; font-weight: 650; }
        input, select, textarea { width: 100%; min-height: 44px; border: 1px solid #9a8e8c; border-radius: 4px; padding: 9px 11px; background: #fff; color: var(--ink); font: inherit; font-size: 14px; }
        textarea { min-height: 106px; resize: vertical; }
        input:focus, select:focus, textarea:focus { border-color: var(--maroon); }
        .filter-form .field { min-width: 180px; }
        .form-card { width: min(620px, 100%); margin: 0 auto; padding: 25px; }
        .form-card.loan-form-card { width: min(980px, 100%); }
        .form-card .field { margin-bottom: 16px; }
        .loan-details-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px; }
        .form-actions { display: flex; flex-wrap: wrap; gap: 9px; margin-top: 20px; }
        .alert { margin-bottom: 17px; border: 1px solid; border-radius: 8px; padding: 12px 15px; font-size: 14px; line-height: 1.5; }
        .alert.success { border-color: #a6f4c5; background: #ecfdf3; color: #067647; }
        .alert.error { border-color: #fecdca; background: #fef3f2; color: #b42318; }
        .alert.info { border-color: #b2ddff; background: #eff8ff; color: #175cd3; }
        .table-wrap { max-width: 100%; }
        table { width: 100%; table-layout: fixed; border-collapse: collapse; font-size: 13px; }
        th, td { overflow-wrap: anywhere; padding: 12px 11px; border-bottom: 1px solid var(--line); text-align: left; vertical-align: top; }
        th { background: #f8fafc; color: #475467; font-size: 11px; letter-spacing: .045em; text-transform: uppercase; }
        tbody tr:last-child td { border-bottom: 0; }
        .badge { display: inline-flex; border-radius: 4px; padding: 5px 9px; font-size: 11px; font-weight: 700; }
        .badge.lengkap { background: #dcfae6; color: #067647; }
        .badge.rusak { background: #fff1e7; color: #b54708; }
        .badge.hilang { background: #fee4e2; color: #b42318; }
        .badge.menunggu { background: #fef0c7; color: #7a2e0e; }
        .muted, .empty { color: var(--muted); }
        .empty { padding: 22px 10px; text-align: center; }
        .section-head { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin-bottom: 13px; }
        .section-head h2 { margin: 0; }
        .login-wrap { min-height: calc(100vh - 150px); display: grid; place-items: center; padding-block: 22px; }
        .login-card { width: min(460px, 100%); border: 1px solid var(--line); border-top: 3px solid var(--maroon); border-radius: 5px; padding: 30px; background: #fff; }
        .login-card .field { margin-top: 18px; }
        .login-card .button { width: 100%; margin-top: 20px; }
        .login-mark { width: 48px; height: 48px; display: block; margin-bottom: 18px; }
        .login-help { margin: 20px 0 0; color: var(--muted); font-size: 13px; line-height: 1.6; }
        .login-help a { display: inline-block; font-weight: 650; text-underline-offset: 3px; }
        .login-reset a { min-height: 44px; display: inline-flex; align-items: center; }
        .loading-feedback { margin: 12px 0 0; color: var(--maroon-dark); font-size: 13px; }
        .loading-feedback[hidden] { display: none; }
        .asset-options { min-width: 0; border: 0; padding: 0; }
        .asset-options legend { margin-bottom: 8px; color: #344054; font-size: 13px; font-weight: 650; }
        .asset-list { border: 1px solid var(--line); border-radius: 4px; padding: 5px 13px; }
        .asset-option { display: flex; align-items: flex-start; gap: 10px; padding: 11px 0; border-bottom: 1px solid var(--line); cursor: pointer; }
        .asset-option:last-child { border-bottom: 0; }
        .asset-option input { width: 18px; min-height: 18px; flex: 0 0 18px; margin: 2px 0 0; accent-color: var(--maroon); }
        .asset-detail { display: block; margin-top: 2px; color: var(--muted); font-size: 12px; }
        .asset-catalog { min-width: 0; border: 0; margin: 0; padding: 0; }
        .asset-catalog > legend { margin-bottom: 12px; color: #344054; font-size: 13px; font-weight: 650; }
        .asset-catalog-section + .asset-catalog-section { margin-top: 24px; }
        .asset-catalog-section h2 { margin: 0 0 12px; font-size: 18px; }
        .asset-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr)); gap: 14px; }
        .asset-card { min-width: 0; overflow: hidden; border: 1px solid var(--line); border-radius: 5px; background: var(--surface); }
        .asset-card-unavailable { background: #f8f6f4; }
        .asset-photo, .asset-photo-placeholder { width: 100%; aspect-ratio: 4 / 3; border-bottom: 1px solid var(--line); }
        .asset-photo { display: block; object-fit: contain; padding: 10px; background: var(--surface); }
        .asset-photo-placeholder { display: grid; place-items: center; padding: 12px; background: #f0ece9; color: #4c3d39; font-size: 13px; text-align: center; }
        .asset-card-content { display: grid; gap: 9px; padding: 13px; }
        .asset-card-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; }
        .asset-select { display: flex; min-width: 0; min-height: 44px; align-items: flex-start; gap: 9px; cursor: pointer; }
        .asset-select input { width: 20px; min-height: 20px; flex: 0 0 20px; margin: 2px 0 0; accent-color: var(--maroon); }
        .asset-select strong, .asset-card-top > strong { color: var(--ink); font-size: 14px; line-height: 1.4; }
        .asset-status { display: inline-flex; min-height: 26px; flex: 0 0 auto; align-items: center; border-radius: 4px; padding: 4px 7px; background: #e9f4ed; color: #155f39; font-size: 11px; font-weight: 700; }
        .asset-status.unavailable { background: #f0ece9; color: #4c3d39; }
        .asset-meta, .asset-stock, .asset-unavailable-reason { margin: 0; font-size: 12px; line-height: 1.45; }
        .asset-meta { color: var(--muted); }
        .asset-stock { color: var(--maroon-dark); font-size: 13px; font-weight: 650; }
        .asset-unavailable-reason { color: var(--ink); }
        .asset-quantity { display: grid; max-width: 120px; gap: 5px; color: #344054; font-size: 12px; font-weight: 650; }
        .field-label { color: #344054; font-size: 13px; font-weight: 650; }
        .asset-photo-current { width: min(100%, 320px); aspect-ratio: 4 / 3; border: 1px solid var(--line); border-radius: 4px; object-fit: contain; background: var(--surface); }
        .asset-summary { margin: 0; padding-left: 18px; }
        .asset-summary li + li { margin-top: 5px; }
        .review-note { display: block; margin-top: 6px; color: var(--muted); font-size: 12px; }
        #reader video { border-radius: 8px; }
        .scan-stage { text-align: center; }
        .scan-stage p { color: var(--muted); font-size: 14px; }
        .qr-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(205px, 1fr)); gap: 15px; }
        .qr-label { display: grid; justify-items: center; gap: 7px; min-height: 245px; border: 1px dashed #98a2b3; border-radius: 10px; padding: 17px; background: #fff; text-align: center; break-inside: avoid; }
        .qr-label h3 { margin: 0; }
        .qr-code { width: 150px; height: 150px; display: grid; place-items: center; }
        .qr-code img, .qr-code canvas { max-width: 150px; }
        .qr-id { margin: 0; font-size: 16px; font-weight: 750; }
        .qr-location { margin: 0; color: var(--muted); font-size: 12px; }
        @media (max-width: 960px) {
            .table-wrap { overflow: visible; }
            table, tbody { display: block; width: 100%; }
            thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); clip-path: inset(50%); white-space: nowrap; }
            tbody tr { display: grid; grid-template-columns: minmax(0, 1fr); margin-bottom: 12px; border: 1px solid var(--line); border-radius: 4px; background: var(--surface); }
            tbody tr:last-child { margin-bottom: 0; }
            td { display: grid; grid-template-columns: minmax(100px, .7fr) minmax(0, 1.3fr); gap: 12px; min-width: 0; padding: 10px 11px; }
            td::before { content: attr(data-label); color: var(--muted); font-weight: 650; }
        }
        @media (max-width: 850px) { .topbar-inner { align-items: flex-start; flex-direction: column; gap: 9px; } .metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 680px) { .loan-details-grid { grid-template-columns: 1fr; } }
        @media (max-width: 540px) {
            .page { padding: 21px 13px 35px; }
            .panel { padding: 16px; }
            .metrics { gap: 9px; }
            .metric { padding: 13px; }
            .metric-value { font-size: 24px; }
            .nav { width: 100%; gap: 2px; }
            .nav a, .nav button { padding: 8px; font-size: 12px; }
            .page-heading { flex-direction: column; }
            .form-card { padding: 20px 16px; }
            .login-card { padding: 24px 20px; }
            .asset-grid { gap: 10px; }
            .asset-card-content { padding: 12px; }
            td { grid-template-columns: minmax(76px, .65fr) minmax(0, 1.35fr); gap: 9px; padding: 9px; }
            .table-wrap .actions { gap: 6px; }
        }
        @media print {
            body { background: #fff; }
            .topbar, .no-print, .alert { display: none !important; }
            .page { width: 100%; padding: 0; }
            .qr-grid { grid-template-columns: repeat(3, 1fr); gap: 8px; }
            .qr-label { min-height: 220px; }
            .table-wrap { overflow: visible; }
            table, tbody { display: table; width: 100%; }
            thead { position: static; width: auto; height: auto; overflow: visible; clip: auto; clip-path: none; white-space: normal; }
            tbody { display: table-row-group; }
            tbody tr { display: table-row; margin: 0; border: 0; background: transparent; }
            td { display: table-cell; padding: 8px 6px; }
            td::before { content: none; }
        }
    </style>
    @stack('head')
</head>
<body>
    <a class="skip-link" href="#konten">Lewati ke isi halaman</a>
    @auth
        @if (auth('asprak')->check())
            <header class="topbar">
                <div class="topbar-inner">
                    <a class="brand" href="{{ route('asprak.dashboard') }}">
                        <img class="brand-mark" src="{{ asset('images/labsins-mark.svg') }}" alt="">
                        <span class="brand-copy">Ruang kerja asprak<small>{{ auth('asprak')->user()->mata_kuliah }}</small></span>
                    </a>
                    <nav class="nav" aria-label="Navigasi asprak">
                        <a href="{{ route('asprak.dashboard') }}" @if (request()->routeIs('asprak.dashboard')) class="active" @endif>Beranda asprak</a>
                        <a href="{{ route('asprak.dashboard') }}#permohonan" @if (request()->routeIs('asprak.permohonan.*')) class="active" @endif>Permohonan</a>
                        <a href="{{ route('asprak.peminjaman.create') }}" @if (request()->routeIs('asprak.peminjaman.*')) class="active" @endif>Catat peminjaman</a>
                        <span>{{ auth('asprak')->user()->nama_asprak }} · {{ auth('asprak')->user()->nim }}</span>
                        <form method="POST" action="{{ route('asprak.logout') }}">
                            @csrf
                            <button type="submit">Keluar</button>
                        </form>
                    </nav>
                </div>
            </header>
        @else
            <header class="topbar">
                <div class="topbar-inner">
                    <a class="brand" href="{{ route('dashboard') }}">
                        <img class="brand-mark" src="{{ asset('images/labsins-mark.svg') }}" alt="">
                        <span class="brand-copy">Labsins<small>Log pemeriksaan harian berbasis QR Code</small></span>
                    </a>
                    <nav class="nav" aria-label="Navigasi utama">
                        <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) class="active" @endif>Dashboard</a>
                        <a href="{{ route('inspeksi.scan') }}" @if (request()->routeIs('inspeksi.*')) class="active" @endif>Inspeksi QR</a>
                        <a href="{{ route('inventaris.index') }}" @if (request()->routeIs('inventaris.index', 'inventaris.create')) class="active" @endif>Inventaris</a>
                        <a href="{{ route('inventaris.labels') }}" @if (request()->routeIs('inventaris.labels')) class="active" @endif>Label QR</a>
                        <a href="{{ route('peminjaman.index') }}" @if (request()->routeIs('peminjaman.index', 'peminjaman.create', 'peminjaman.store', 'peminjaman-alat.*')) class="active" @endif>Peminjaman</a>
                        <a href="{{ route('peminjaman.permohonan.index') }}" @if (request()->routeIs('peminjaman.permohonan.*')) class="active" @endif>Permohonan</a>
                        <a href="{{ route('asprak-akun.index') }}" @if (request()->routeIs('asprak-akun.*')) class="active" @endif>Akun asprak</a>
                        <a href="{{ route('bahan-habis-pakai.index') }}" @if (request()->routeIs('bahan-habis-pakai.*', 'pemakaian-bhp.*')) class="active" @endif>Stok BHP</a>
                        <span>{{ auth('web')->user()->nama_asisten }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit">Keluar</button>
                        </form>
                    </nav>
                </div>
            </header>
        @endif
    @else
        <header class="topbar">
            <div class="topbar-inner">
                <a class="brand" href="{{ route('home') }}">
                    <img class="brand-mark" src="{{ asset('images/labsins-mark.svg') }}" alt="">
                    <span class="brand-copy">Labsins<small>D3 Teknologi Telekomunikasi · Universitas Telkom</small></span>
                </a>
                <nav class="nav" aria-label="Navigasi utama">
                    <a href="{{ route('home') }}">Beranda</a>
                    <a href="{{ route('peminjaman.permohonan.create') }}" @if (request()->routeIs('peminjaman.permohonan.create')) class="active" @endif>Ajukan pinjaman</a>
                    <a href="{{ route('login') }}" @if (request()->routeIs('login', 'asprak.login')) class="active" @endif>Masuk</a>
                </nav>
            </div>
        </header>
    @endauth

    <main id="konten" class="page">
        @if (session('status'))
            <div class="alert success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert error" role="alert">{{ $errors->first() }}</div>
        @endif
        @yield('content')
    </main>
    <script>
        document.addEventListener('submit', (event) => {
            const form = event.target;
            const button = event.submitter;

            if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-loading') || !(button instanceof HTMLButtonElement)) {
                return;
            }

            button.disabled = true;
            button.textContent = button.dataset.loadingLabel || 'Memproses...';
            form.setAttribute('aria-busy', 'true');

            const feedback = form.querySelector('[data-loading-feedback]');

            if (feedback) {
                feedback.hidden = false;
            }
        });
    </script>
</body>
</html>
