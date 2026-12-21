@extends('layouts.app')

@section('title', 'Akun asprak')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Akun asisten praktikum</h1>
            <p class="subtitle">Buat akun untuk asprak yang sudah ditugaskan dan bagikan kredensialnya secara langsung.</p>
        </div>
        <a class="button" href="{{ route('asprak-akun.create') }}">Tambah akun asprak</a>
    </div>

    <section class="panel" aria-labelledby="accounts-heading">
        <div class="section-head">
            <h2 id="accounts-heading">Daftar akun</h2>
        </div>
        @if ($aspraks->isEmpty())
            <p class="empty">Belum ada akun asprak. Gunakan tombol “Tambah akun asprak” untuk membuat akun pertama.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Nama</th>
                            <th scope="col">NIM</th>
                            <th scope="col">Mata kuliah</th>
                            <th scope="col">Email akun</th>
                            <th scope="col">Status akun</th>
                            <th scope="col">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($aspraks as $asprak)
                            <tr>
                                <td data-label="Nama">{{ $asprak->nama_asprak }}</td>
                                <td data-label="NIM">{{ $asprak->nim }}</td>
                                <td data-label="Mata kuliah">{{ $asprak->mata_kuliah }}</td>
                                <td data-label="Email akun">{{ $asprak->email ?: '-' }}</td>
                                <td data-label="Status akun">{{ $asprak->aktif ? 'Aktif' : 'Tidak aktif' }}</td>
                                <td data-label="Tindakan">
                                    <div class="actions">
                                        <a class="button secondary" href="{{ route('asprak-akun.password.edit', $asprak) }}">Atur ulang kata sandi</a>
                                        <form method="POST" action="{{ route('asprak-akun.destroy', $asprak) }}" onsubmit="return confirm('Hapus akun asprak ini secara permanen?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="button danger" type="submit">Hapus akun</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $aspraks->links() }}</div>
        @endif
    </section>
@endsection
