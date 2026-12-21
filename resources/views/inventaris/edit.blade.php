@extends('layouts.app')

@section('title', 'Ubah data inventaris')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Ubah data inventaris</h1>
            <p class="subtitle">Atur identitas alat dan apakah alat boleh dipinjam.</p>
        </div>
    </div>

    <section class="form-card">
        <form method="POST" action="{{ route('inventaris.update', $alat) }}" enctype="multipart/form-data" data-loading>
            @csrf
            @method('PUT')
            <div class="field">
                <label>ID alat untuk QR</label>
                <input type="text" value="{{ $alat->id_alat }}" disabled>
            </div>
            <div class="field">
                <label for="nama_alat">Nama alat</label>
                <input id="nama_alat" name="nama_alat" type="text" value="{{ old('nama_alat', $alat->nama_alat) }}" maxlength="100" required>
            </div>
            <div class="field">
                <label for="lokasi_meja">Lokasi penyimpanan</label>
                <input id="lokasi_meja" name="lokasi_meja" type="text" value="{{ old('lokasi_meja', $alat->lokasi_meja) }}" maxlength="50" required>
            </div>
            <div class="field">
                <label for="jumlah_alat">Jumlah unit</label>
                <input id="jumlah_alat" name="jumlah_alat" type="number" min="1" max="999" value="{{ old('jumlah_alat', $alat->jumlah_alat) }}" required>
            </div>
            @if ($alat->foto_path)
                <div class="field">
                    <span class="field-label">Foto saat ini</span>
                    <img class="asset-photo-current" src="{{ asset('storage/' . $alat->foto_path) }}" alt="Foto {{ $alat->nama_alat }}" loading="lazy">
                </div>
            @endif
            <div class="field">
                <label for="foto">Ganti foto alat</label>
                <input id="foto" name="foto" type="file" accept=".jpg,.jpeg,.png,.webp" aria-describedby="foto-help">
                <span id="foto-help" class="muted">JPG, PNG, atau WebP. Maksimal 4 MB. Kosongkan jika foto tidak diganti.</span>
            </div>
            <div class="field">
                <label>
                    <input type="checkbox" name="bisa_dipinjam" value="1" @checked(old('bisa_dipinjam', $alat->bisa_dipinjam))>
                    Alat boleh dipinjam
                </label>
            </div>
            <div class="form-actions">
                <button class="button" type="submit" data-loading-label="Menyimpan perubahan...">Simpan perubahan</button>
                <a class="button secondary" href="{{ route('inventaris.index') }}">Batal</a>
            </div>
            <p class="loading-feedback" data-loading-feedback role="status" hidden>Perubahan inventaris sedang disimpan.</p>
        </form>
    </section>
@endsection
