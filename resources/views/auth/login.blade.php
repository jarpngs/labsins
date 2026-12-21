@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <div class="login-wrap">
        <section class="login-card">
            <img class="login-mark" src="{{ asset('images/labsins-mark.svg') }}" alt="">
            <h1>Masuk asisten laboratorium</h1>
            <p class="subtitle">Gunakan akun asisten untuk mengelola inventaris, mengisi inspeksi, dan meninjau permohonan praktikan.</p>

            <form method="POST" action="{{ route('login.store') }}">
                @csrf
                <div class="field">
                    <label for="username">Username</label>
                    <input id="username" name="username" type="text" value="{{ old('username') }}" autocomplete="username" required autofocus>
                </div>
                <div class="field">
                    <label for="password">Kata sandi</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                </div>
                <button class="button" type="submit">Masuk sebagai asisten</button>
            </form>

            <p class="login-help login-reset">
                <a href="{{ route('password.request', 'asisten') }}">Lupa kata sandi?</a>
            </p>
            <p class="login-help">Asprak memiliki akses tersendiri.
                <a href="{{ route('asprak.login') }}">Masuk ke ruang kerja asprak</a>
            </p>
            <p class="login-help">Praktikan ingin meminjam alat?
                <a href="{{ route('peminjaman.permohonan.create') }}">Ajukan permohonan tanpa akun</a>
            </p>
        </section>
    </div>
@endsection
