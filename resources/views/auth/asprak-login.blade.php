@extends('layouts.app')

@section('title', 'Masuk asprak')

@section('content')
    <div class="login-wrap">
        <section class="login-card" aria-labelledby="login-heading">
            <img class="login-mark" src="{{ asset('images/labsins-mark.svg') }}" alt="">
            <h1 id="login-heading">Masuk ruang kerja asprak</h1>
            <p class="subtitle">Gunakan NIM dan kata sandi yang diberikan oleh asisten laboratorium.</p>

            <form method="POST" action="{{ route('asprak.login.store') }}" data-loading>
                @csrf
                <div class="field">
                    <label for="nim">NIM</label>
                    <input id="nim" name="nim" type="text" value="{{ old('nim') }}" autocomplete="username" maxlength="30" required autofocus>
                </div>
                <div class="field">
                    <label for="password">Kata sandi</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                </div>
                <button class="button" type="submit" data-loading-label="Memeriksa akun...">Masuk sebagai asprak</button>
                <p class="loading-feedback" data-loading-feedback hidden role="status">Sedang memeriksa akun asprak.</p>
            </form>

            <p class="login-help login-reset">
                <a href="{{ route('password.request', 'asprak') }}">Lupa kata sandi?</a>
            </p>
            <p class="login-help">Belum memiliki akun? Hubungi asisten laboratorium. Pendaftaran asprak tidak dibuka untuk umum.</p>
            <p class="login-help"><a href="{{ route('login') }}">Masuk sebagai asisten laboratorium</a></p>
        </section>
    </div>
@endsection
