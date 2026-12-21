@extends('layouts.app')

@section('title', 'Stok BHP')

@section('content')
    <div class="page-heading">
        <div>
            <h1>Stok bahan habis pakai</h1>
            <p class="subtitle">Kelola persediaan BHP dan pantau pemakaian praktikan. Stok berkurang saat pemakaian dicatat.</p>
        </div>
        <a class="button success" href="{{ route('pemakaian-bhp.create') }}">Catat pemakaian</a>
    </div>

    <section class="panel">
        <h2>Tambah BHP ke persediaan</h2>
        <form method="POST" action="{{ route('bahan-habis-pakai.store') }}" class="form-grid">
            @csrf
            <div class="field" style="flex: 1 1 180px;">
                <label for="nama">Nama bahan</label>
                <input id="nama" name="nama" value="{{ old('nama') }}" maxlength="100" required>
            </div>
            <div class="field" style="flex: 0 1 140px;">
                <label for="satuan">Satuan</label>
                <input id="satuan" name="satuan" value="{{ old('satuan') }}" maxlength="30" placeholder="pcs, ml, gram" required>
            </div>
            <div class="field" style="flex: 0 1 145px;">
                <label for="stok">Stok awal</label>
                <input id="stok" name="stok" type="number" min="0" step="0.01" value="{{ old('stok', '0') }}" required>
            </div>
            <div class="field" style="flex: 0 1 145px;">
                <label for="stok_minimum">Batas stok rendah</label>
                <input id="stok_minimum" name="stok_minimum" type="number" min="0" step="0.01" value="{{ old('stok_minimum', '0') }}" required>
            </div>
            <button class="button" type="submit">Tambah BHP</button>
        </form>
    </section>

    <section class="panel">
        <div class="section-head">
            <h2>Persediaan saat ini</h2>
            <span class="muted">{{ $bahan->count() }} jenis BHP</span>
        </div>
        @if ($bahan->isEmpty())
            <p class="empty">Belum ada bahan habis pakai yang dicatat.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Nama bahan</th><th>Stok</th><th>Batas rendah</th><th>Status</th><th>Tambah stok</th></tr></thead>
                    <tbody>
                        @foreach ($bahan as $item)
                            <tr>
                                <td data-label="Nama bahan"><strong>{{ $item->nama }}</strong></td>
                                <td data-label="Stok">{{ $item->stok }} {{ $item->satuan }}</td>
                                <td data-label="Batas rendah">{{ $item->stok_minimum }} {{ $item->satuan }}</td>
                                <td data-label="Status">
                                    @if ((float) $item->stok <= (float) $item->stok_minimum)
                                        <span class="badge rusak">Stok rendah</span>
                                    @else
                                        <span class="badge lengkap">Tersedia</span>
                                    @endif
                                </td>
                                <td data-label="Tambah stok">
                                    <form method="POST" action="{{ route('bahan-habis-pakai.restock', $item) }}" class="form-grid">
                                        @csrf
                                        <label class="field">
                                            <span class="muted">Jumlah masuk</span>
                                            <input aria-label="Jumlah stok {{ $item->nama }}" name="jumlah" type="number" min="0.01" step="0.01" required>
                                        </label>
                                        <button class="button secondary" type="submit">Tambah</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="panel">
        <div class="section-head">
            <h2>Riwayat pemakaian BHP</h2>
            <span class="muted">{{ $riwayat->total() }} catatan</span>
        </div>
        @if ($riwayat->isEmpty())
            <p class="empty">Belum ada pemakaian BHP yang dicatat.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Waktu</th><th>Bahan</th><th>Jumlah</th><th>Praktikan</th><th>Kegiatan</th><th>Dicatat oleh</th></tr></thead>
                    <tbody>
                        @foreach ($riwayat as $pemakaian)
                            <tr>
                                <td data-label="Waktu">{{ $pemakaian->waktu_pemakaian?->format('d/m/Y H:i') ?? '-' }}</td>
                                <td data-label="Bahan">{{ $pemakaian->bahanHabisPakai?->nama ?? 'BHP tidak ditemukan' }}</td>
                                <td data-label="Jumlah">{{ $pemakaian->jumlah }} {{ $pemakaian->bahanHabisPakai?->satuan }}</td>
                                <td data-label="Praktikan">{{ $pemakaian->nama_praktikan }}</td>
                                <td data-label="Kegiatan">{{ $pemakaian->kegiatan }}</td>
                                <td data-label="Dicatat oleh">{{ $pemakaian->asisten?->nama_asisten ?? 'Tidak diketahui' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $riwayat->links() }}
        @endif
    </section>
@endsection
