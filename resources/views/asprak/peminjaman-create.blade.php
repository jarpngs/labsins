@extends('layouts.app')

@section('title', 'Catat peminjaman alat')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Catat peminjaman alat</h1>
            <p class="subtitle">Transaksi akan tersimpan atas nama {{ auth('asprak')->user()->nama_asprak }}.</p>
        </div>
    </div>

    <form class="form-card loan-form-card" method="POST" action="{{ route('asprak.peminjaman.store') }}" data-loading>
        @csrf
        <div class="loan-details-grid">
            <div class="field">
                <label for="nama_peminjam">Nama peminjam</label>
                <input id="nama_peminjam" name="nama_peminjam" type="text" value="{{ old('nama_peminjam') }}" maxlength="100" required>
            </div>
            <div class="field">
                <label for="nomor_hp">Nomor WhatsApp</label>
                <input id="nomor_hp" name="nomor_hp" type="tel" value="{{ old('nomor_hp') }}" maxlength="30" autocomplete="tel" placeholder="Contoh: 6281234567890" required>
            </div>
            <div class="field">
                <label for="keperluan">Keperluan</label>
                <input id="keperluan" name="keperluan" type="text" value="{{ old('keperluan') }}" maxlength="200" required>
            </div>
            <div class="field">
                <label for="tanggal_kembali">Tanggal rencana kembali</label>
                <input id="tanggal_kembali" name="tanggal_kembali" type="date" min="{{ now()->toDateString() }}" value="{{ old('tanggal_kembali') }}" required>
            </div>
        </div>
        @include('peminjaman.asset-catalog', [
            'judul' => 'Alat yang dipinjam',
            'alat' => $alat,
            'alatTidakBisaDipinjam' => $alatTidakBisaDipinjam,
        ])
        <div class="form-actions">
            <button class="button" type="submit" @disabled($alat->isEmpty()) data-loading-label="Menyimpan peminjaman...">Simpan peminjaman</button>
            <a class="button secondary" href="{{ route('asprak.dashboard') }}">Kembali ke ruang kerja</a>
        </div>
        <p class="loading-feedback" data-loading-feedback hidden role="status">Sedang menyimpan transaksi peminjaman.</p>
    </form>
@endsection
