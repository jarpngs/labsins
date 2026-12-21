@extends('layouts.app')

@section('title', 'Peminjaman alat')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Peminjaman alat</h1>
            <p class="subtitle">Catat alat yang dipinjam dan tandai pengembaliannya saat diterima.</p>
        </div>
        <div class="actions">
            <a class="button secondary" href="{{ route('peminjaman.permohonan.index') }}">Tinjau permohonan</a>
            <a class="button" href="{{ route('peminjaman.create') }}">Catat peminjaman</a>
        </div>
    </div>

    <section class="panel">
        <div class="section-head">
            <h2>Riwayat peminjaman</h2>
            <span class="muted">{{ $peminjaman->total() }} transaksi</span>
        </div>
        @if ($peminjaman->isEmpty())
            <p class="empty">Belum ada transaksi peminjaman alat.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Peminjam</th><th>Keperluan</th><th>Rencana kembali</th><th>Dicatat oleh</th><th>Alat dan pengembalian</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($peminjaman as $transaksi)
                            <tr>
                                <td data-label="Peminjam"><strong>{{ $transaksi->nama_peminjam }}</strong></td>
                                <td data-label="Keperluan">{{ $transaksi->keperluan }}</td>
                                <td data-label="Rencana kembali">{{ $transaksi->tanggal_kembali?->format('d/m/Y') ?? '-' }}</td>
                                <td data-label="Dicatat oleh">{{ $transaksi->asisten?->nama_asisten ?? $transaksi->asprak?->nama_asprak ?? 'Tidak diketahui' }}</td>
                                <td data-label="Alat dan pengembalian">
                                    <ul style="margin: 0; padding-left: 18px;">
                                        @foreach ($transaksi->alatDipinjam as $detail)
                                            <li style="margin-bottom: 8px;">
                                                {{ $detail->alat?->nama_alat ?? 'Alat tidak ditemukan' }}
                                                <strong>({{ $detail->id_alat }})</strong>
                                                · {{ $detail->jumlah }} pcs
                                                @if ($detail->dikembalikan_pada)
                                                    <span class="muted">· Dikembalikan {{ $detail->dikembalikan_pada->format('d/m/Y H:i') }}</span>
                                                @else
                                                    <form method="POST" action="{{ route('peminjaman-alat.return', $detail) }}" style="display: inline;">
                                                        @csrf
                                                        <button class="button secondary" type="submit">Tandai kembali</button>
                                                    </form>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $peminjaman->links() }}
        @endif
    </section>
@endsection
