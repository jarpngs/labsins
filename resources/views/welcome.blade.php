<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Aplikasi web untuk mencatat inspeksi harian inventaris laboratorium menggunakan QR Code.">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/labsins-mark.svg') }}">
    <title>Labsins | D3 Teknologi Telekomunikasi</title>
    <style>
        :root {
            color-scheme: light;
            --maroon: #861d32;
            --maroon-dark: #651426;
            --ink: #262020;
            --muted: #5c5555;
            --line: #ded8d5;
            --paper: #fff;
            --canvas: #f8f6f4;
            font-family: "Segoe UI", Arial, sans-serif;
            font-synthesis: none;
            text-rendering: optimizeLegibility;
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body { margin: 0; background: var(--canvas); color: var(--ink); }
        a { color: inherit; }
        a:focus-visible { outline: 3px solid var(--maroon); outline-offset: 4px; }
        .skip-link { position: absolute; top: 8px; left: 8px; z-index: 2; min-height: 44px; display: flex; align-items: center; transform: translateY(-150%); border-radius: 3px; padding: 10px 14px; background: var(--paper); color: var(--maroon-dark); }
        .skip-link:focus { transform: translateY(0); }
        .site-header { border-bottom: 1px solid var(--line); background: var(--paper); }
        .header-inner, .page-width { width: min(1160px, 100%); margin-inline: auto; padding-inline: 28px; }
        .header-inner { min-height: 78px; display: flex; align-items: center; justify-content: space-between; gap: 24px; }
        .wordmark { min-height: 48px; display: flex; align-items: center; gap: 12px; color: var(--maroon-dark); text-decoration: none; font-family: Georgia, "Times New Roman", serif; font-size: 20px; font-weight: 700; line-height: 1.1; }
        .wordmark-mark { width: 48px; height: 48px; flex: 0 0 48px; }
        .wordmark-copy { display: flex; flex-direction: column; }
        .wordmark small { display: block; margin-top: 5px; color: var(--muted); font-family: "Segoe UI", Arial, sans-serif; font-size: 12px; font-weight: 500; }
        .site-nav { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; }
        .site-nav a { min-height: 44px; display: inline-flex; align-items: center; justify-content: center; border-radius: 4px; padding: 9px 13px; font-size: 14px; text-decoration: none; }
        .site-nav a:not(.nav-cta):hover { background: var(--canvas); }
        .site-nav .nav-cta, .button-primary { background: var(--maroon); color: var(--paper); font-weight: 650; }
        .site-nav .nav-cta:hover, .button-primary:hover { background: var(--maroon-dark); }
        main { overflow: clip; }
        .hero { padding-block: clamp(54px, 8vw, 100px) clamp(58px, 8vw, 92px); background: var(--paper); }
        .hero-grid { display: grid; grid-template-columns: minmax(0, 1.08fr) minmax(300px, .82fr); align-items: center; gap: clamp(36px, 7vw, 94px); }
        .institution { margin: 0 0 19px; color: var(--maroon); font-size: 13px; font-weight: 700; }
        h1, h2, h3, p { margin-top: 0; }
        h1 { max-width: 680px; margin-bottom: 19px; color: var(--maroon-dark); font-family: Georgia, "Times New Roman", serif; font-size: clamp(38px, 5.4vw, 66px); font-weight: 500; letter-spacing: -.035em; line-height: 1.08; }
        .hero-copy { max-width: 570px; color: var(--muted); font-size: 17px; line-height: 1.7; }
        .hero-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-top: 27px; }
        .button { min-height: 46px; display: inline-flex; align-items: center; justify-content: center; border: 1px solid var(--maroon); border-radius: 4px; padding: 10px 17px; text-decoration: none; font-size: 14px; }
        .button-secondary { color: var(--maroon-dark); }
        .button-secondary:hover { background: var(--canvas); }
        .register { position: relative; border: 1px solid #cfc4c0; padding: 25px 27px 26px 34px; background: var(--paper); }
        .register::before { position: absolute; inset-block: 0; left: 14px; width: 1px; background: #d7aab2; content: ""; }
        .register-heading { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; padding-bottom: 17px; border-bottom: 1px solid var(--line); }
        .register-heading h2 { margin: 0; color: var(--maroon-dark); font-family: Georgia, "Times New Roman", serif; font-size: 22px; font-weight: 500; }
        .register-heading span { color: var(--muted); font-size: 12px; }
        .register-list { margin: 4px 0 0; }
        .register-row { display: grid; grid-template-columns: minmax(92px, .72fr) 1fr; gap: 16px; padding: 14px 0; border-bottom: 1px solid var(--line); }
        .register-row:last-child { border-bottom: 0; }
        .register-row dt { color: var(--muted); font-size: 13px; }
        .register-row dd { margin: 0; color: var(--ink); font-size: 14px; font-weight: 600; line-height: 1.45; }
        .section { padding-block: clamp(56px, 8vw, 88px); }
        .section-heading { max-width: 650px; margin-bottom: 30px; }
        .section-kicker { margin-bottom: 11px; color: var(--maroon); font-size: 13px; font-weight: 700; }
        h2 { color: var(--maroon-dark); font-family: Georgia, "Times New Roman", serif; font-size: clamp(29px, 3.6vw, 42px); font-weight: 500; letter-spacing: -.025em; line-height: 1.16; }
        .section-intro { max-width: 620px; margin-bottom: 0; color: var(--muted); font-size: 16px; line-height: 1.7; }
        .workflow { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); }
        .workflow-step { min-width: 0; padding: 23px 24px 24px 0; }
        .workflow-step + .workflow-step { border-left: 1px solid var(--line); padding-left: 24px; }
        .step-number { display: block; margin-bottom: 21px; color: var(--maroon); font-family: Georgia, "Times New Roman", serif; font-size: 19px; }
        .workflow-step h3 { margin-bottom: 8px; color: var(--ink); font-size: 17px; }
        .workflow-step p { margin: 0; color: var(--muted); font-size: 14px; line-height: 1.65; }
        .record-section { background: #f0ece9; }
        .record-grid { display: grid; grid-template-columns: minmax(0, .86fr) minmax(330px, 1fr); align-items: start; gap: clamp(36px, 8vw, 105px); }
        .record-grid .section-heading { margin-bottom: 0; }
        .record-sheet { border-top: 3px solid var(--maroon); background: var(--paper); padding: 23px 26px 13px; }
        .record-sheet h3 { margin-bottom: 5px; font-family: Georgia, "Times New Roman", serif; font-size: 21px; font-weight: 500; }
        .record-sheet > p { margin-bottom: 13px; color: var(--muted); font-size: 13px; line-height: 1.5; }
        .record-item { display: grid; grid-template-columns: minmax(110px, .7fr) 1fr; gap: 20px; padding: 13px 0; border-top: 1px solid var(--line); }
        .record-item span:first-child { color: var(--muted); font-size: 13px; }
        .record-item span:last-child { color: var(--ink); font-size: 14px; font-weight: 600; line-height: 1.45; }
        .closing { padding-block: 58px; background: var(--maroon-dark); color: var(--paper); }
        .closing-inner { display: flex; align-items: center; justify-content: space-between; gap: 28px; }
        .closing h2 { max-width: 620px; margin-bottom: 8px; color: var(--paper); }
        .closing p { max-width: 570px; margin: 0; color: #f0dfe2; font-size: 15px; line-height: 1.6; }
        .closing .button { flex-shrink: 0; border-color: var(--paper); background: var(--paper); color: var(--maroon-dark); }
        .closing .button:hover { background: #f0ece9; }
        .site-footer { padding-block: 21px; background: var(--paper); }
        .footer-inner { display: flex; align-items: center; justify-content: space-between; gap: 18px; color: var(--muted); font-size: 12px; }
        .footer-inner p { margin: 0; }
        .footer-inner a { min-height: 44px; display: inline-flex; align-items: center; color: var(--maroon-dark); font-size: 13px; font-weight: 650; text-decoration-thickness: 1px; text-underline-offset: 3px; }
        @media (max-width: 850px) {
            .header-inner { align-items: flex-start; flex-direction: column; gap: 9px; padding-block: 16px; }
            .hero-grid, .record-grid { grid-template-columns: minmax(0, 1fr); gap: 32px; }
            .hero-copy, .section-heading { max-width: 650px; }
            .register, .record-sheet { max-width: 620px; }
        }
        @media (max-width: 680px) {
            .header-inner, .page-width { padding-inline: 20px; }
            .header-inner { min-height: 0; align-items: flex-start; flex-direction: column; gap: 9px; padding-block: 16px; }
            .site-nav { width: 100%; justify-content: flex-start; gap: 3px; }
            .site-nav a { padding-inline: 10px; font-size: 13px; }
            .hero { padding-block: 49px 56px; }
            .hero-grid, .record-grid { grid-template-columns: minmax(0, 1fr); }
            .hero-grid { gap: 34px; }
            h1 { max-width: 560px; font-size: clamp(38px, 10vw, 54px); }
            .hero-copy { font-size: 16px; }
            .register { max-width: 520px; }
            .section { padding-block: 55px; }
            .workflow { grid-template-columns: minmax(0, 1fr); }
            .workflow-step, .workflow-step + .workflow-step { display: grid; grid-template-columns: 36px 1fr; column-gap: 12px; padding: 17px 0; border-left: 0; }
            .workflow-step + .workflow-step { border-top: 1px solid var(--line); }
            .step-number { grid-row: span 2; margin: 0; }
            .workflow-step h3 { margin-bottom: 5px; }
            .record-grid { gap: 28px; }
            .closing-inner { align-items: flex-start; flex-direction: column; }
        }
        @media (max-width: 400px) {
            .header-inner, .page-width { padding-inline: 16px; }
            .site-nav a { padding-inline: 7px; font-size: 12px; }
            .site-nav .nav-cta { padding-inline: 10px; }
            .register { padding-right: 17px; }
            .register-row, .record-item { grid-template-columns: minmax(86px, .65fr) 1fr; gap: 12px; }
            .footer-inner { align-items: flex-start; flex-direction: column; gap: 4px; }
        }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
        }
    </style>
</head>
<body>
    <a class="skip-link" href="#konten">Lewati ke isi halaman</a>
    <header class="site-header">
        <div class="header-inner">
            <a class="wordmark" href="{{ route('home') }}">
                <img class="wordmark-mark" src="{{ asset('images/labsins-mark.svg') }}" alt="">
                <span class="wordmark-copy">
                    Labsins
                    <small>D3 Teknologi Telekomunikasi · Universitas Telkom</small>
                </span>
            </a>
            <nav class="site-nav" aria-label="Navigasi utama">
                <a href="#alur">Alur pemeriksaan</a>
                <a href="#pencatatan">Data inspeksi</a>
                @if (auth('asprak')->check())
                    <a href="{{ route('asprak.peminjaman.create') }}">Catat peminjaman</a>
                    <a class="nav-cta" href="{{ route('asprak.dashboard') }}">Ruang kerja asprak</a>
                @elseif (auth('web')->check())
                    <a href="{{ route('peminjaman.permohonan.index') }}">Permohonan praktikan</a>
                    <a class="nav-cta" href="{{ route('dashboard') }}">Buka dashboard</a>
                @else
                    <a href="{{ route('peminjaman.permohonan.create') }}">Ajukan pinjaman</a>
                    <a class="nav-cta" href="{{ route('login') }}">Masuk</a>
                @endif
            </nav>
        </div>
    </header>

    <main id="konten">
        <section class="hero">
            <div class="page-width hero-grid">
                <div>
                    <p class="institution">Laboratorium D3 Teknologi Telekomunikasi · Universitas Telkom</p>
                    <h1>Pemeriksaan alat lab, tercatat setiap hari.</h1>
                    <p class="hero-copy">Asisten mengelola data alat, memindai QR untuk mencatat kondisinya, lalu meninjau riwayat inspeksi di dashboard. Praktikan dapat mengirim permohonan pinjam, dan asisten mencatat transaksi setelah menyetujuinya.</p>
                    <div class="hero-actions">
                        @if (auth('asprak')->check())
                            <a class="button button-primary" href="{{ route('asprak.dashboard') }}">Buka ruang kerja asprak</a>
                            <a class="button button-secondary" href="{{ route('asprak.peminjaman.create') }}">Catat peminjaman</a>
                        @elseif (auth('web')->check())
                            <a class="button button-primary" href="{{ route('dashboard') }}">Buka dashboard</a>
                            <a class="button button-secondary" href="{{ route('peminjaman.permohonan.index') }}">Tinjau permohonan</a>
                        @else
                            <a class="button button-primary" href="{{ route('peminjaman.permohonan.create') }}">Ajukan pinjaman alat</a>
                        @endif
                    </div>
                </div>

                <aside class="register" aria-labelledby="register-title">
                    <div class="register-heading">
                        <h2 id="register-title">Isi log inspeksi</h2>
                        <span>Dicatat per pemeriksaan</span>
                    </div>
                    <dl class="register-list">
                        <div class="register-row">
                            <dt>Identitas</dt>
                            <dd>ID dan nama alat</dd>
                        </div>
                        <div class="register-row">
                            <dt>Lokasi</dt>
                            <dd>Tempat penyimpanan alat</dd>
                        </div>
                        <div class="register-row">
                            <dt>Kondisi</dt>
                            <dd>Lengkap / Baik, Rusak, atau Hilang</dd>
                        </div>
                        <div class="register-row">
                            <dt>Catatan</dt>
                            <dd>Waktu, petugas, dan keterangan pemeriksaan</dd>
                        </div>
                    </dl>
                </aside>
            </div>
        </section>

        <section class="section page-width" id="alur">
            <div class="section-heading">
                <p class="section-kicker">Alur pemeriksaan</p>
                <h2>Dari label alat ke riwayat inspeksi.</h2>
                <p class="section-intro">Petugas bisa memindai QR menggunakan kamera browser. Jika pemindaian tidak tersedia, ID alat juga dapat dipilih secara manual.</p>
            </div>
            <div class="workflow">
                <article class="workflow-step">
                    <span class="step-number">01</span>
                    <h3>Pilih alat</h3>
                    <p>Pindai QR pada label atau masukkan ID alat dari daftar inventaris.</p>
                </article>
                <article class="workflow-step">
                    <span class="step-number">02</span>
                    <h3>Catat kondisi</h3>
                    <p>Pilih status alat dan tambahkan catatan bila ada hal yang perlu diperhatikan.</p>
                </article>
                <article class="workflow-step">
                    <span class="step-number">03</span>
                    <h3>Tinjau hasil</h3>
                    <p>Buka dashboard untuk melihat cakupan pemeriksaan dan riwayat pada tanggal yang dipilih.</p>
                </article>
            </div>
        </section>

        <section class="section record-section" id="pencatatan">
            <div class="page-width record-grid">
                <div class="section-heading">
                    <p class="section-kicker">Catatan inventaris</p>
                    <h2>Informasi pemeriksaan tersimpan bersama identitas alat.</h2>
                    <p class="section-intro">Setiap catatan menghubungkan alat yang diperiksa dengan status, waktu pemeriksaan, dan petugas yang mengisi log.</p>
                </div>
                <div class="record-sheet">
                    <h3>Ringkasan yang tersedia</h3>
                    <p>Dashboard dapat difilter menurut tanggal dan kondisi alat.</p>
                    <div class="record-item">
                        <span>Ringkasan harian</span>
                        <span>Total alat, sudah dan belum diperiksa</span>
                    </div>
                    <div class="record-item">
                        <span>Cakupan</span>
                        <span>Persentase inventaris yang telah diperiksa</span>
                    </div>
                    <div class="record-item">
                        <span>Perlu perhatian</span>
                        <span>Alat dengan kondisi rusak atau hilang</span>
                    </div>
                    <div class="record-item">
                        <span>Riwayat</span>
                        <span>Waktu, petugas, kondisi, dan catatan inspeksi</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="closing">
            <div class="page-width closing-inner">
                <div>
                    <h2>Mulai dari pemeriksaan alat hari ini.</h2>
                    <p>Asisten dapat masuk melalui tombol Masuk di bagian atas. Praktikan dapat mengajukan pinjaman tanpa akun.</p>
                </div>
                @if (auth('asprak')->check())
                    <a class="button" href="{{ route('asprak.dashboard') }}">Buka ruang kerja asprak</a>
                @elseif (auth('web')->check())
                    <a class="button" href="{{ route('dashboard') }}">Buka dashboard</a>
                @else
                    <a class="button" href="{{ route('peminjaman.permohonan.create') }}">Ajukan pinjaman alat</a>
                @endif
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="page-width footer-inner">
            <p>Aplikasi Web Log Inspeksi Harian Inventaris Laboratorium Berbasis QR Code</p>
            <a href="#konten">Kembali ke atas</a>
        </div>
    </footer>
</body>
</html>
