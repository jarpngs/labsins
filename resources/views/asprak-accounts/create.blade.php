@extends('layouts.app')

@section('title', 'Tambah akun asprak')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Tambah akun asprak</h1>
            <p class="subtitle">Akun ini digunakan untuk meninjau permohonan dan mencatat peminjaman alat.</p>
        </div>
    </div>

    <form class="form-card" method="POST" action="{{ route('asprak-akun.store') }}" data-loading>
        @csrf
        <div class="field">
            <label for="nama_asprak">Nama lengkap</label>
            <input id="nama_asprak" name="nama_asprak" type="text" value="{{ old('nama_asprak') }}" maxlength="100" autocomplete="name" required>
        </div>
        <div class="field">
            <label for="nim">NIM</label>
            <input id="nim" name="nim" type="text" value="{{ old('nim') }}" maxlength="30" autocomplete="off" required>
        </div>
        <div class="field">
            <label for="mata_kuliah">Mata kuliah yang diampu</label>
            <input id="mata_kuliah" name="mata_kuliah" type="text" value="{{ old('mata_kuliah') }}" maxlength="120" required>
        </div>
        <div class="field">
            <label for="email">Email akun asprak</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required>
            <span class="asset-detail">Email ini menerima kode verifikasi akun dan kode pemulihan kata sandi asprak.</span>
        </div>
        <div class="field">
            <label for="password">Kata sandi awal</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
            <span class="asset-detail">Minimal 8 karakter. Sampaikan kata sandi kepada asprak secara langsung.</span>
        </div>
        <div class="field">
            <label for="password_confirmation">Ulangi kata sandi awal</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
        </div>
        <div class="form-actions">
            <button class="button" type="submit" data-loading-label="Membuat akun...">Buat akun</button>
            <a class="button secondary" href="{{ route('asprak-akun.index') }}">Kembali</a>
        </div>
        <p class="loading-feedback" data-loading-feedback hidden role="status">Sedang menyimpan akun asprak.</p>
    </form>
@endsection
