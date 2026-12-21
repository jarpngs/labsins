@extends('layouts.app')

@section('title', 'Ajukan peminjaman alat')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Ajukan peminjaman alat</h1>
            <p class="subtitle">Isi data praktikan dan alat yang dibutuhkan. Asisten laboratorium akan meninjau permohonan sebelum mencatat peminjaman. Catat nomor permohonan yang tampil setelah formulir dikirim.</p>
        </div>
    </div>

    <section class="form-card loan-form-card">
        <form method="POST" action="{{ route('peminjaman.permohonan.store') }}" data-loading>
            @csrf
            <div class="loan-details-grid">
                <div class="field">
                    <label for="nim">NIM atau ID praktikan</label>
                    <input id="nim" name="nim" value="{{ old('nim') }}" maxlength="30" autocomplete="off" required>
                </div>
                <div class="field">
                    <label for="nama_peminjam">Nama praktikan</label>
                    <input id="nama_peminjam" name="nama_peminjam" value="{{ old('nama_peminjam') }}" maxlength="100" autocomplete="name" required>
                </div>
                <div class="field">
                    <label for="nomor_hp">Nomor WhatsApp</label>
                    <input id="nomor_hp" name="nomor_hp" value="{{ old('nomor_hp') }}" maxlength="30" autocomplete="tel" placeholder="Contoh: 6281234567890" required>
                    <span class="muted">Gunakan nomor WhatsApp aktif. Kode negara dapat ditulis dengan 62.</span>
                </div>
                <div class="field">
                    <label for="keperluan">Keperluan peminjaman</label>
                    <input id="keperluan" name="keperluan" value="{{ old('keperluan') }}" maxlength="200" placeholder="Contoh: Praktikum elektronika" required>
                </div>
                <div class="field">
                    <label for="tanggal_kembali">Rencana tanggal kembali</label>
                    <input id="tanggal_kembali" name="tanggal_kembali" type="date" min="{{ now()->toDateString() }}" value="{{ old('tanggal_kembali') }}" required>
                </div>
            </div>

            @include('peminjaman.asset-catalog', [
                'judul' => 'Alat yang dimohonkan',
                'alat' => $alat,
                'alatTidakBisaDipinjam' => $alatTidakBisaDipinjam,
            ])

            <div class="form-actions">
                <button class="button" type="submit" data-loading-label="Mengirim..." @disabled($alat->isEmpty())>Kirim permohonan</button>
                <a class="button secondary" href="{{ route('home') }}">Kembali ke halaman utama</a>
            </div>
            <p class="loading-feedback" data-loading-feedback role="status" hidden>Permohonan sedang dikirim.</p>
        </form>
    </section>
@endsection
