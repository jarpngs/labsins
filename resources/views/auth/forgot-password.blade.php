@extends('layouts.app')

@section('title', 'Lupa kata sandi')

@section('content')
    <div class="login-wrap">
        <section class="login-card" aria-labelledby="reset-heading">
            <h1 id="reset-heading">Lupa kata sandi?</h1>
            <p class="subtitle">
                {{ $broker === 'asprak'
                    ? 'Masukkan email akun asprak. Jika email terdaftar, kami akan mengirim kode pemulihan 6 angka.'
                    : 'Masukkan email pemulihan untuk akun asisten laboratorium. Jika email terdaftar, kami akan mengirim tautan reset.' }}
            </p>

            <form method="POST" action="{{ route('password.email', $broker) }}" data-loading>
                @csrf
                <div class="field">
                    <label for="email">Email akun</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required autofocus>
                </div>
                <button class="button" type="submit" data-loading-label="Mengirim...">{{ $broker === 'asprak' ? 'Kirim kode pemulihan' : 'Kirim tautan reset' }}</button>
                <p class="loading-feedback" data-loading-feedback hidden role="status">Sedang mengirim tautan reset.</p>
            </form>

            <p class="login-help login-reset"><a href="{{ $broker === 'asprak' ? route('asprak.login') : route('login') }}">Kembali ke halaman masuk</a></p>
        </section>
    </div>
@endsection
