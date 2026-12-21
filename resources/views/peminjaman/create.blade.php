@extends('layouts.app')

@section('title', 'Catat peminjaman')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Catat peminjaman alat</h1>
            <p class="subtitle">Pilih satu atau beberapa alat yang tersedia untuk dimasukkan dalam transaksi yang sama.</p>
        </div>
    </div>

    <section class="form-card loan-form-card">
        <form method="POST" action="{{ route('peminjaman.store') }}" data-loading>
            @csrf
            <div class="loan-details-grid">
                <div class="field">
                    <label for="nama_peminjam">Nama peminjam / praktikan</label>
                    <input id="nama_peminjam" name="nama_peminjam" value="{{ old('nama_peminjam') }}" maxlength="100" required>
                </div>
                <div class="field">
                    <label for="nomor_hp">Nomor WhatsApp</label>
                    <input id="nomor_hp" name="nomor_hp" value="{{ old('nomor_hp') }}" maxlength="30" autocomplete="tel" placeholder="Contoh: 6281234567890" required>
                </div>
                <div class="field">
                    <label for="keperluan">Keperluan peminjaman</label>
                    <input id="keperluan" name="keperluan" value="{{ old('keperluan') }}" maxlength="200" placeholder="Contoh: Praktikum rangkaian listrik" required>
                </div>
                <div class="field">
                    <label for="tanggal_kembali">Rencana tanggal kembali</label>
                    <input id="tanggal_kembali" name="tanggal_kembali" type="date" min="{{ now()->toDateString() }}" value="{{ old('tanggal_kembali') }}" required>
                </div>
            </div>

            @include('peminjaman.asset-catalog', [
                'judul' => 'Alat yang dipinjam',
                'alat' => $alat,
                'alatTidakBisaDipinjam' => $alatTidakBisaDipinjam,
            ])

            <div class="form-actions">
                <button class="button" type="submit" data-loading-label="Menyimpan peminjaman..." @disabled($alat->isEmpty())>Simpan peminjaman</button>
                <a class="button secondary" href="{{ route('peminjaman.index') }}">Kembali</a>
            </div>
            <p class="loading-feedback" data-loading-feedback role="status" hidden>Peminjaman sedang disimpan.</p>
        </form>
    </section>
@endsection
