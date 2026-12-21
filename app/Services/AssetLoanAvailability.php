<?php

namespace App\Services;

use App\Models\AlatInventaris;
use App\Models\LogInspeksi;
use App\Models\PeminjamanAlat;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class AssetLoanAvailability
{
    /**
     * @return array{
     *     bisaDipinjam: Collection<int, AlatInventaris>,
     *     tidakBisaDipinjam: Collection<int, AlatInventaris>
     * }
     */
    public function catalogAssets(): array
    {
        $latestInspectionIds = LogInspeksi::query()
            ->selectRaw('MAX(id_log)')
            ->groupBy('id_alat');
        $latestInspections = LogInspeksi::query()
            ->whereIn('id_log', $latestInspectionIds)
            ->get(['id_alat', 'status'])
            ->keyBy('id_alat');
        $borrowedQuantities = PeminjamanAlat::query()
            ->whereNull('dikembalikan_pada')
            ->groupBy('id_alat')
            ->selectRaw('id_alat, SUM(jumlah) as borrowed_quantity')
            ->pluck('borrowed_quantity', 'id_alat');

        $assets = AlatInventaris::query()
            ->orderBy('id_alat')
            ->get();

        $assets->each(function (AlatInventaris $asset) use ($borrowedQuantities, $latestInspections): void {
            $availableQuantity = max(
                0,
                $asset->jumlah_alat - (int) ($borrowedQuantities[$asset->id_alat] ?? 0),
            );
            $inspectionStatus = $latestInspections->get($asset->id_alat)?->status;
            $unavailableReason = null;

            if (! $asset->bisa_dipinjam) {
                $unavailableReason = 'Alat ini ditandai tidak dapat dipinjam.';
            } elseif (in_array($inspectionStatus, ['Rusak', 'Hilang'], true)) {
                $unavailableReason = "Status inspeksi terakhir: {$inspectionStatus}.";
            } elseif ($availableQuantity === 0) {
                $unavailableReason = 'Stok sedang habis dipinjam.';
            }

            $asset->setAttribute('jumlah_tersedia', $availableQuantity);
            $asset->setAttribute('status_inspeksi_terakhir', $inspectionStatus);
            $asset->setAttribute('alasan_tidak_bisa_dipinjam', $unavailableReason);
        });

        return [
            'bisaDipinjam' => $assets
                ->filter(fn (AlatInventaris $asset): bool => $asset->alasan_tidak_bisa_dipinjam === null)
                ->values(),
            'tidakBisaDipinjam' => $assets
                ->reject(fn (AlatInventaris $asset): bool => $asset->alasan_tidak_bisa_dipinjam === null)
                ->values(),
        ];
    }

    public function availableAssets(): Collection
    {
        return $this->catalogAssets()['bisaDipinjam'];
    }

    /**
     * @param  array<int, string>  $assetIds
     */
    public function lockAndAssertAvailable(array $assetIds, array $quantities = []): void
    {
        $lockedAssets = AlatInventaris::query()
            ->whereIn('id_alat', $assetIds)
            ->where('bisa_dipinjam', true)
            ->orderBy('id_alat')
            ->lockForUpdate()
            ->get();

        if ($lockedAssets->count() !== count($assetIds)) {
            throw ValidationException::withMessages([
                'id_alat' => 'Salah satu alat tidak lagi tersedia untuk dipinjam.',
            ]);
        }

        foreach ($lockedAssets as $asset) {
            $requestedQuantity = (int) ($quantities[$asset->id_alat] ?? 1);
            $borrowedQuantity = (int) PeminjamanAlat::query()
                ->where('id_alat', $asset->id_alat)
                ->whereNull('dikembalikan_pada')
                ->sum('jumlah');
            $availableQuantity = $asset->jumlah_alat - $borrowedQuantity;

            if ($requestedQuantity < 1 || $requestedQuantity > $availableQuantity) {
                throw ValidationException::withMessages([
                    'jumlah_alat' => "Jumlah {$asset->nama_alat} yang tersedia hanya {$availableQuantity} pcs.",
                    'id_alat' => "Jumlah {$asset->nama_alat} yang tersedia hanya {$availableQuantity} pcs.",
                ]);
            }
        }

        $latestInspectionIds = LogInspeksi::query()
            ->selectRaw('MAX(id_log)')
            ->groupBy('id_alat');
        $problematicAssetIds = LogInspeksi::query()
            ->whereIn('id_log', $latestInspectionIds)
            ->whereIn('status', ['Rusak', 'Hilang'])
            ->whereIn('id_alat', $assetIds)
            ->pluck('id_alat');

        if ($problematicAssetIds->isNotEmpty()) {
            throw ValidationException::withMessages([
                'id_alat' => 'Alat yang dipilih sedang dipinjam atau berstatus rusak/hilang.',
            ]);
        }
    }
}
