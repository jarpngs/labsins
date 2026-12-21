@extends('layouts.app')

@section('title', 'Catat pemakaian BHP')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Catat pemakaian BHP</h1>
            <p class="subtitle">Masukkan pemakaian praktikan agar stok laboratorium otomatis diperbarui.</p>
        </div>
    </div>

    <section class="form-card">
        @if ($bahan->isEmpty())
            <p class="empty">Belum ada data BHP. Tambahkan bahan dan stok terlebih dahulu.</p>
            <a class="button" href="{{ route('bahan-habis-pakai.index') }}">Kelola stok BHP</a>
        @else
            <form method="POST" action="{{ route('pemakaian-bhp.store') }}">
                @csrf
                <div class="field">
                    <label for="bahan_habis_pakai_id">Bahan habis pakai</label>
                    <select id="bahan_habis_pakai_id" name="bahan_habis_pakai_id" required>
                        <option value="">Pilih BHP</option>
                        @foreach ($bahan as $item)
                            <option value="{{ $item->id }}" @selected((string) old('bahan_habis_pakai_id') === (string) $item->id)>
                                {{ $item->nama }} — stok {{ $item->stok }} {{ $item->satuan }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="jumlah">Jumlah yang digunakan</label>
                    <input id="jumlah" name="jumlah" type="number" min="0.01" step="0.01" value="{{ old('jumlah') }}" required>
                </div>
                <div class="field">
                    <label for="nama_praktikan">Nama praktikan</label>
                    <input id="nama_praktikan" name="nama_praktikan" value="{{ old('nama_praktikan') }}" maxlength="100" required>
                </div>
                <div class="field">
                    <label for="kegiatan">Kegiatan / kelas praktikum</label>
                    <input id="kegiatan" name="kegiatan" value="{{ old('kegiatan') }}" maxlength="150" placeholder="Contoh: Praktikum Elektronika kelas A" required>
                </div>
                <div class="form-actions">
                    <button class="button success" type="submit">Catat pemakaian dan kurangi stok</button>
                    <a class="button secondary" href="{{ route('bahan-habis-pakai.index') }}">Kembali</a>
                </div>
            </form>
        @endif
    </section>
@endsection
