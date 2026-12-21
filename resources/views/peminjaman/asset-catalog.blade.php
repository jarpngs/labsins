@php($selectedAssetIds = old('id_alat', []))

<fieldset class="field asset-catalog">
    <legend>{{ $judul }}</legend>

    <section class="asset-catalog-section" aria-labelledby="asset-borrowable-heading">
        <h2 id="asset-borrowable-heading">Bisa dipinjam</h2>
        @if ($alat->isEmpty())
            <p class="empty">Belum ada alat yang tersedia untuk dipinjam. Asisten dapat memeriksa status inventaris dan hasil inspeksi.</p>
        @else
            <div class="asset-grid">
                @foreach ($alat as $item)
                    <article class="asset-card">
                        @if ($item->foto_path)
                            <img class="asset-photo" src="{{ asset('storage/' . $item->foto_path) }}" alt="Foto {{ $item->nama_alat }}" loading="lazy">
                        @else
                            <div class="asset-photo-placeholder" role="img" aria-label="Foto {{ $item->nama_alat }} belum diunggah">
                                Foto belum diunggah
                            </div>
                        @endif
                        <div class="asset-card-content">
                            <div class="asset-card-top">
                                <label class="asset-select" for="alat-pilihan-{{ $loop->index }}">
                                    <input
                                        id="alat-pilihan-{{ $loop->index }}"
                                        type="checkbox"
                                        name="id_alat[]"
                                        value="{{ $item->id_alat }}"
                                        @checked(is_array($selectedAssetIds) && in_array($item->id_alat, $selectedAssetIds, true))
                                    >
                                    <strong>{{ $item->nama_alat }}</strong>
                                </label>
                                <span class="asset-status">Bisa dipinjam</span>
                            </div>
                            <p class="asset-meta">{{ $item->id_alat }} · {{ $item->lokasi_meja }}</p>
                            <p class="asset-stock">Tersedia {{ $item->jumlah_tersedia }} pcs</p>
                            <label class="asset-quantity">
                                Jumlah
                                <input
                                    type="number"
                                    name="jumlah_alat[{{ $item->id_alat }}]"
                                    min="1"
                                    max="{{ $item->jumlah_tersedia }}"
                                    value="{{ old('jumlah_alat.' . $item->id_alat, 1) }}"
                                >
                            </label>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section class="asset-catalog-section" aria-labelledby="asset-unavailable-heading">
        <h2 id="asset-unavailable-heading">Tidak bisa dipinjam</h2>
        @if ($alatTidakBisaDipinjam->isEmpty())
            <p class="empty">Tidak ada alat lain yang dibatasi saat ini.</p>
        @else
            <div class="asset-grid">
                @foreach ($alatTidakBisaDipinjam as $item)
                    <article class="asset-card asset-card-unavailable">
                        @if ($item->foto_path)
                            <img class="asset-photo" src="{{ asset('storage/' . $item->foto_path) }}" alt="Foto {{ $item->nama_alat }}" loading="lazy">
                        @else
                            <div class="asset-photo-placeholder" role="img" aria-label="Foto {{ $item->nama_alat }} belum diunggah">
                                Foto belum diunggah
                            </div>
                        @endif
                        <div class="asset-card-content">
                            <div class="asset-card-top">
                                <strong>{{ $item->nama_alat }}</strong>
                                <span class="asset-status unavailable">Tidak bisa dipinjam</span>
                            </div>
                            <p class="asset-meta">{{ $item->id_alat }} · {{ $item->lokasi_meja }}</p>
                            <p class="asset-unavailable-reason">{{ $item->alasan_tidak_bisa_dipinjam }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</fieldset>
