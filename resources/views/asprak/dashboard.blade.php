@extends('layouts.app')

@section('title', 'Ruang kerja asprak')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Ruang kerja asisten praktikum</h1>
            <p class="subtitle">{{ auth('asprak')->user()->nama_asprak }} · {{ auth('asprak')->user()->nim }} · {{ auth('asprak')->user()->mata_kuliah }}</p>
        </div>
        <a class="button" href="{{ route('asprak.peminjaman.create') }}">Catat peminjaman alat</a>
    </div>

    <div class="metrics" aria-label="Ringkasan aktivitas asprak">
        <section class="metric">
            <div class="metric-label">Permohonan menunggu</div>
            <div class="metric-value">{{ $menungguCount }}</div>
            <div class="metric-note">Menunggu keputusan asisten atau asprak</div>
        </section>
        <section class="metric">
            <div class="metric-label">Alat masih dipinjam oleh Anda</div>
            <div class="metric-value">{{ $peminjamanAktifCount }}</div>
            <div class="metric-note">Belum tercatat dikembalikan</div>
        </section>
    </div>

    <section id="permohonan" class="panel" aria-labelledby="requests-heading">
        <div class="section-head">
            <h2 id="requests-heading">Permohonan praktikan</h2>
        </div>
        @if ($permohonan->isEmpty())
            <p class="empty">Tidak ada permohonan yang menunggu. Permohonan baru dari praktikan akan muncul di bagian ini.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Pemohon dan NIM</th>
                            <th scope="col">Keperluan</th>
                            <th scope="col">Alat</th>
                            <th scope="col">Rencana kembali</th>
                            <th scope="col">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($permohonan as $item)
                            <tr>
                                <td data-label="Pemohon dan NIM">{{ $item->nama_peminjam }}<span class="review-note">{{ $item->nim }}</span></td>
                                <td data-label="Keperluan">{{ $item->keperluan }}</td>
                                <td data-label="Alat">
                                    <ul class="asset-summary">
                                        @foreach ($item->alatDiminta as $alatDiminta)
                                            <li>{{ $alatDiminta->alat?->nama_alat ?? $alatDiminta->id_alat }} · {{ $alatDiminta->jumlah }} pcs</li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td data-label="Rencana kembali">{{ $item->tanggal_kembali->format('d M Y') }}</td>
                                <td data-label="Tindakan">
                                    <div class="actions">
                                        <form method="POST" action="{{ route('asprak.permohonan.approve', $item) }}">
                                            @csrf
                                            <button class="button success" type="submit">Setujui</button>
                                        </form>
                                        <form method="POST" action="{{ route('asprak.permohonan.reject', $item) }}">
                                            @csrf
                                            <button class="button danger" type="submit">Tolak</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $permohonan->links() }}</div>
        @endif
    </section>

    <section class="panel" aria-labelledby="loans-heading">
        <div class="section-head">
            <h2 id="loans-heading">Peminjaman yang Anda catat</h2>
        </div>
        @if ($peminjaman->isEmpty())
            <p class="empty">Belum ada peminjaman yang dicatat menggunakan akun Anda. Transaksi baru dapat dibuat melalui tombol “Catat peminjaman alat”.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Peminjam</th>
                            <th scope="col">Keperluan</th>
                            <th scope="col">Alat dan status</th>
                            <th scope="col">Rencana kembali</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($peminjaman as $transaksi)
                            <tr>
                                <td data-label="Peminjam">{{ $transaksi->nama_peminjam }}</td>
                                <td data-label="Keperluan">{{ $transaksi->keperluan }}</td>
                                <td data-label="Alat dan status">
                                    <ul class="asset-summary">
                                        @foreach ($transaksi->alatDipinjam as $alat)
                                            <li>
                                                {{ $alat->alat?->nama_alat ?? $alat->id_alat }}
                                                · {{ $alat->jumlah }} pcs
                                                @if ($alat->dikembalikan_pada)
                                                    <span class="review-note">Sudah dikembalikan</span>
                                                @else
                                                    <form class="return-form" method="POST" action="{{ route('asprak.peminjaman-alat.return', $alat) }}">
                                                        @csrf
                                                        <button class="button secondary" type="submit">Catat pengembalian</button>
                                                    </form>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td data-label="Rencana kembali">{{ $transaksi->tanggal_kembali->format('d M Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $peminjaman->links() }}</div>
        @endif
    </section>
@endsection
