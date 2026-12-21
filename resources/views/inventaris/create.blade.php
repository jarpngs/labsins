@extends('layouts.app')

@section('title', 'Tambah alat')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Tambah inventaris</h1>
            <p class="subtitle">Masukkan identitas alat sesuai label inventaris laboratorium.</p>
        </div>
    </div>

    <section class="form-card">
        <form method="POST" action="{{ route('inventaris.store') }}" enctype="multipart/form-data" data-loading>
            @csrf
            <div class="field">
                <label for="id_alat">ID alat untuk QR</label>
                <input id="id_alat" name="id_alat" type="text" value="{{ old('id_alat') }}" maxlength="50" placeholder="Contoh: QR-005" required>
            </div>
            <div class="field">
                <label for="nama_alat">Nama alat</label>
                <input id="nama_alat" name="nama_alat" type="text" value="{{ old('nama_alat') }}" maxlength="100" placeholder="Contoh: Tang potong" required>
            </div>
            <div class="field">
                <label for="lokasi_meja">Lokasi penyimpanan</label>
                <input id="lokasi_meja" name="lokasi_meja" type="text" value="{{ old('lokasi_meja') }}" maxlength="50" placeholder="Contoh: Meja praktikum 3" required>
            </div>
            <div class="field">
                <label for="jumlah_alat">Jumlah unit</label>
                <input id="jumlah_alat" name="jumlah_alat" type="number" min="1" max="999" value="{{ old('jumlah_alat', 1) }}" required>
            </div>
            <div class="field">
                <label for="foto">Foto alat</label>
                <input id="foto" name="foto" type="file" accept=".jpg,.jpeg,.png,.webp" aria-describedby="foto-help">
                <span id="foto-help" class="muted">JPG, PNG, atau WebP. Ukuran maksimal 4 MB.</span>
            </div>
            <div class="field">
                <label>
                    <input type="checkbox" name="bisa_dipinjam" value="1" @checked(old('bisa_dipinjam'))>
                    Alat boleh dipinjam
                </label>
            </div>
            <div class="form-actions">
                <button class="button" type="submit" data-loading-label="Menyimpan alat...">Simpan alat</button>
                <a class="button secondary" href="{{ route('inventaris.index') }}">Batal</a>
            </div>
            <p class="loading-feedback" data-loading-feedback role="status" hidden>Data alat sedang disimpan.</p>
        </form>
    </section>
@endsection
