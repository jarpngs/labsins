@extends('layouts.app')

@section('title', 'Permohonan peminjaman')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Permohonan peminjaman</h1>
            <p class="subtitle">Tinjau permintaan praktikan. Persetujuan akan membuat catatan peminjaman resmi.</p>
        </div>
        <a class="button secondary" href="{{ route('peminjaman.index') }}">Riwayat peminjaman</a>
    </div>

    <section class="panel">
        <div class="section-head">
            <h2>Daftar permohonan</h2>
            <span class="muted">{{ $permohonan->total() }} permohonan</span>
        </div>

        @if ($permohonan->isEmpty())
            <p class="empty">Belum ada permohonan. Permintaan praktikan akan muncul di halaman ini.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Praktikan</th>
                            <th>Keperluan</th>
                            <th>Tanggal kembali</th>
                            <th>Alat</th>
                            <th>Status</th>
                            <th>Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($permohonan as $item)
                            <tr>
                                <td data-label="Praktikan">
                                    <strong>{{ $item->nama_peminjam }}</strong><br>
                                    <span class="muted">{{ $item->nim }}</span>
                                </td>
                                <td data-label="Keperluan">{{ $item->keperluan }}</td>
                                <td data-label="Tanggal kembali">{{ $item->tanggal_kembali?->format('d/m/Y') }}</td>
                                <td data-label="Alat">
                                    <ul class="asset-summary">
                                        @foreach ($item->alatDiminta as $detail)
                                            <li>{{ $detail->alat?->nama_alat ?? 'Alat tidak ditemukan' }} ({{ $detail->id_alat }}) · {{ $detail->jumlah }} pcs</li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td data-label="Status">
                                    @if ($item->status === \App\Models\PermohonanPeminjaman::STATUS_MENUNGGU)
                                        <span class="badge menunggu">Menunggu</span>
                                    @elseif ($item->status === \App\Models\PermohonanPeminjaman::STATUS_DISETUJUI)
                                        <span class="badge lengkap">Disetujui</span>
                                    @else
                                        <span class="badge hilang">Ditolak</span>
                                    @endif
                                    @if ($item->asistenPeninjau || $item->asprakPeninjau)
                                        <span class="review-note">Ditinjau {{ $item->asistenPeninjau?->nama_asisten ?? $item->asprakPeninjau?->nama_asprak }}</span>
                                    @endif
                                </td>
                                <td data-label="Tindakan">
                                    @if ($item->status === \App\Models\PermohonanPeminjaman::STATUS_MENUNGGU)
                                        <div class="actions">
                                            <form method="POST" action="{{ route('peminjaman.permohonan.approve', $item) }}" data-loading>
                                                @csrf
                                                <button class="button success" type="submit" data-loading-label="Menyetujui...">Setujui dan catat</button>
                                                <span class="loading-feedback" data-loading-feedback role="status" hidden>Permohonan sedang disetujui.</span>
                                            </form>
                                            <form method="POST" action="{{ route('peminjaman.permohonan.reject', $item) }}" data-loading>
                                                @csrf
                                                <button class="button danger" type="submit" data-loading-label="Menolak...">Tolak</button>
                                                <span class="loading-feedback" data-loading-feedback role="status" hidden>Permohonan sedang ditolak.</span>
                                            </form>
                                        </div>
                                    @elseif ($item->peminjaman_id)
                                        <a href="{{ route('peminjaman.index') }}">Lihat peminjaman</a>
                                    @else
                                        <span class="muted">Tidak ada tindakan</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $permohonan->links() }}
        @endif
    </section>
@endsection
