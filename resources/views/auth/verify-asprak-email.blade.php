@extends('layouts.app')

@section('title', 'Verifikasi email asprak')

@section('content')
    <div class="login-wrap">
        <section class="login-card" aria-labelledby="verify-heading">
            <h1 id="verify-heading">Verifikasi email asprak</h1>
            <p class="subtitle">Masukkan kode 6 angka yang dikirim ke email akun asprak untuk mengaktifkan akun.</p>

            @if (session('status'))
                <p class="alert">{{ session('status') }}</p>
            @endif

            <form method="POST" action="{{ route('asprak.verify-email.store') }}" data-loading>
                @csrf
                <input type="hidden" name="nim" value="{{ old('nim', $nim) }}">
                <div class="field">
                    <label>Email akun</label>
                    <input type="email" value="{{ $email }}" disabled>
                </div>
                <div class="field">
                    <label for="code">Kode verifikasi 6 angka</label>
                    <input id="code" name="code" type="text" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" value="{{ old('code') }}" required autofocus>
                </div>
                <button class="button" type="submit" data-loading-label="Memverifikasi...">Verifikasi akun</button>
            </form>

            <form method="POST" action="{{ route('asprak.verify-email.resend') }}" data-loading>
                @csrf
                <input type="hidden" name="nim" value="{{ old('nim', $nim) }}">
                <button class="button secondary" type="submit">Kirim ulang kode</button>
            </form>
        </section>
    </div>
@endsection
