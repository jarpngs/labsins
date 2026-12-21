@extends('layouts.app')

@section('title', 'Atur ulang kata sandi asprak')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Atur ulang kata sandi</h1>
            <p class="subtitle">{{ $asprak->nama_asprak }} · NIM {{ $asprak->nim }}</p>
        </div>
    </div>

    <section class="form-card" aria-labelledby="password-heading">
        <h2 id="password-heading">Kata sandi baru</h2>
        <p class="muted">Tentukan kata sandi sementara, lalu sampaikan langsung kepada pemilik akun.</p>
        <form method="POST" action="{{ route('asprak-akun.password.update', $asprak) }}" data-loading>
            @csrf
            @method('PUT')
            <div class="field">
                <label for="password">Kata sandi baru</label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="255" required autofocus>
            </div>
            <div class="field">
                <label for="password_confirmation">Ulangi kata sandi baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" maxlength="255" required>
            </div>
            <div class="form-actions">
                <button class="button" type="submit" data-loading-label="Menyimpan kata sandi...">Simpan kata sandi</button>
                <a class="button secondary" href="{{ route('asprak-akun.index') }}">Batal</a>
            </div>
            <p class="loading-feedback" data-loading-feedback hidden role="status">Sedang menyimpan kata sandi.</p>
        </form>
    </section>
@endsection
