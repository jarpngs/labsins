@extends('layouts.app')

@section('title', 'Buat kata sandi baru')

@section('content')
    <div class="login-wrap">
        <section class="login-card" aria-labelledby="reset-heading">
            <h1 id="reset-heading">Buat kata sandi baru</h1>
            <p class="subtitle">Atur kata sandi baru untuk akun {{ $accountLabel }}.</p>

            <form method="POST" action="{{ route('password.update', $broker) }}" data-loading>
                @csrf
                @if ($broker === 'asprak')
                    <div class="field">
                        <label for="code">Kode pemulihan 6 angka</label>
                        <input id="code" name="code" type="text" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" value="{{ old('code') }}" required autofocus>
                    </div>
                @else
                    <input type="hidden" name="token" value="{{ $token }}">
                @endif
                <div class="field">
                    <label for="email">Email akun</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required autofocus>
                </div>
                <div class="field">
                    <label for="password">Kata sandi baru</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="255" required>
                </div>
                <div class="field">
                    <label for="password_confirmation">Ulangi kata sandi baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" maxlength="255" required>
                </div>
                <button class="button" type="submit" data-loading-label="Menyimpan kata sandi...">Simpan kata sandi</button>
                <p class="loading-feedback" data-loading-feedback hidden role="status">Sedang menyimpan kata sandi.</p>
            </form>

            <p class="login-help login-reset">
                <a href="{{ $broker === 'asprak' ? route('asprak.login') : route('login') }}">Kembali ke halaman masuk</a>
            </p>
        </section>
    </div>
@endsection
