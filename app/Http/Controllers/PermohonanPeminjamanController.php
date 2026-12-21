<?php

namespace App\Http\Controllers;

use App\Models\Peminjaman;
use App\Models\PermohonanPeminjaman;
use App\Services\AssetLoanAvailability;
use App\Services\WhatsAppNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PermohonanPeminjamanController extends Controller
{
    public function create(AssetLoanAvailability $availability): View
    {
        $assetCatalog = $availability->catalogAssets();

        return view('peminjaman-permohonan.create', [
            'alat' => $assetCatalog['bisaDipinjam'],
            'alatTidakBisaDipinjam' => $assetCatalog['tidakBisaDipinjam'],
        ]);
    }

    public function store(Request $request, AssetLoanAvailability $availability): RedirectResponse
    {
        $data = $request->validate([
            'nim' => ['required', 'string', 'max:30'],
            'nomor_hp' => ['required', 'string', 'regex:/^[0-9+\-\s]{10,20}$/'],
            'nama_peminjam' => ['required', 'string', 'max:100'],
            'keperluan' => ['required', 'string', 'max:200'],
            'tanggal_kembali' => ['required', 'date', 'after_or_equal:today'],
            'id_alat' => ['required', 'array', 'min:1'],
            'id_alat.*' => ['required', 'string', 'distinct', 'exists:alat_inventaris,id_alat'],
            'jumlah_alat' => ['nullable', 'array'],
            'jumlah_alat.*' => ['required', 'integer', 'min:1', 'max:999'],
        ], [
            'nim.required' => 'NIM atau ID praktikan wajib diisi.',
            'nim.max' => 'NIM atau ID praktikan maksimal 30 karakter.',
            'nomor_hp.required' => 'Nomor WhatsApp wajib diisi.',
            'nomor_hp.regex' => 'Format nomor WhatsApp tidak valid.',
            'nama_peminjam.required' => 'Nama praktikan wajib diisi.',
            'keperluan.required' => 'Keperluan peminjaman wajib diisi.',
            'tanggal_kembali.required' => 'Tanggal rencana kembali wajib diisi.',
            'tanggal_kembali.after_or_equal' => 'Tanggal kembali tidak boleh sebelum hari ini.',
            'id_alat.required' => 'Pilih minimal satu alat untuk dimohonkan.',
            'id_alat.min' => 'Pilih minimal satu alat untuk dimohonkan.',
            'id_alat.*.distinct' => 'Alat yang sama tidak boleh dipilih lebih dari satu kali.',
            'id_alat.*.exists' => 'Salah satu alat tidak lagi terdaftar di inventaris.',
            'jumlah_alat.*.required' => 'Jumlah alat wajib diisi.',
            'jumlah_alat.*.integer' => 'Jumlah alat harus berupa angka.',
            'jumlah_alat.*.min' => 'Jumlah alat minimal 1 pcs.',
        ]);

        $permohonan = DB::transaction(function () use ($data, $availability): PermohonanPeminjaman {
            $availability->lockAndAssertAvailable($data['id_alat'], $data['jumlah_alat'] ?? []);

            $permohonan = PermohonanPeminjaman::query()->create([
                'nim' => $data['nim'],
                'nomor_hp' => $data['nomor_hp'],
                'nama_peminjam' => $data['nama_peminjam'],
                'keperluan' => $data['keperluan'],
                'tanggal_kembali' => $data['tanggal_kembali'],
            ]);

            $permohonan->alatDiminta()->createMany(
                collect($data['id_alat'])
                    ->map(fn (string $assetId): array => [
                        'id_alat' => $assetId,
                        'jumlah' => (int) ($data['jumlah_alat'][$assetId] ?? 1),
                    ])
                    ->all(),
            );

            return $permohonan;
        });

        return redirect()->route('peminjaman.permohonan.create')
            ->with('status', "Permohonan #{$permohonan->getKey()} tercatat. Asisten laboratorium akan meninjau ketersediaan alat.");
    }

    public function index(): View
    {
        return view('peminjaman-permohonan.index', [
            'permohonan' => PermohonanPeminjaman::query()
                ->with(['alatDiminta.alat', 'asistenPeninjau', 'asprakPeninjau'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(20),
        ]);
    }

    public function approve(
        Request $request,
        PermohonanPeminjaman $permohonanPeminjaman,
        AssetLoanAvailability $availability,
        WhatsAppNotificationService $whatsApp,
    ): RedirectResponse {
        $assetNames = $permohonanPeminjaman->alatDiminta()
            ->with('alat')
            ->get()
            ->map(fn ($item) => $item->alat?->nama_alat ?? $item->id_alat)
            ->join(', ');

        DB::transaction(function () use ($request, $permohonanPeminjaman, $availability): void {
            $permohonan = PermohonanPeminjaman::query()
                ->whereKey($permohonanPeminjaman->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($permohonan->status !== PermohonanPeminjaman::STATUS_MENUNGGU) {
                throw ValidationException::withMessages([
                    'permohonan' => 'Permohonan ini sudah ditinjau sebelumnya.',
                ]);
            }

            $assetIds = $permohonan->alatDiminta()
                ->orderBy('id_alat')
                ->pluck('id_alat')
                ->all();
            $quantities = $permohonan->alatDiminta()
                ->pluck('jumlah', 'id_alat')
                ->map(fn ($jumlah) => (int) $jumlah)
                ->all();
            $availability->lockAndAssertAvailable($assetIds, $quantities);

            $peminjaman = Peminjaman::query()->create([
                'username' => $this->reviewerIdentifier($request),
                'nama_peminjam' => $permohonan->nama_peminjam,
                'nomor_hp' => $permohonan->nomor_hp,
                'keperluan' => $permohonan->keperluan,
                'tanggal_kembali' => $permohonan->tanggal_kembali->toDateString(),
            ]);

            $peminjaman->alatDipinjam()->createMany(
                collect($assetIds)
                    ->map(fn (string $assetId): array => [
                        'id_alat' => $assetId,
                        'jumlah' => (int) $quantities[$assetId],
                    ])
                    ->all(),
            );

            $permohonan->update([
                'status' => PermohonanPeminjaman::STATUS_DISETUJUI,
                'ditinjau_oleh' => $this->reviewerIdentifier($request),
                'ditinjau_pada' => now(),
                'peminjaman_id' => $peminjaman->getKey(),
            ]);
        });

        $permohonanPeminjaman->refresh();
        $sent = $whatsApp->send(
            $permohonanPeminjaman->nomor_hp ?? '',
            "Halo {$permohonanPeminjaman->nama_peminjam}, permohonan peminjaman Anda telah disetujui. Alat: {$assetNames}. Rencana pengembalian: {$permohonanPeminjaman->tanggal_kembali->format('d/m/Y')}. Mohon ambil dan kembalikan alat tepat waktu.",
        );

        return redirect()->route($this->reviewQueueRoute($request))
            ->with('status', $sent
                ? 'Permohonan disetujui, peminjaman dicatat, dan pemberitahuan WhatsApp dikirim.'
                : 'Permohonan disetujui dan peminjaman berhasil dicatat. Pemberitahuan WhatsApp belum dikirim.');
    }

    public function reject(Request $request, PermohonanPeminjaman $permohonanPeminjaman): RedirectResponse
    {
        DB::transaction(function () use ($request, $permohonanPeminjaman): void {
            $permohonan = PermohonanPeminjaman::query()
                ->whereKey($permohonanPeminjaman->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($permohonan->status !== PermohonanPeminjaman::STATUS_MENUNGGU) {
                throw ValidationException::withMessages([
                    'permohonan' => 'Permohonan ini sudah ditinjau sebelumnya.',
                ]);
            }

            $permohonan->update([
                'status' => PermohonanPeminjaman::STATUS_DITOLAK,
                'ditinjau_oleh' => $this->reviewerIdentifier($request),
                'ditinjau_pada' => now(),
            ]);
        });

        return redirect()->route($this->reviewQueueRoute($request))
            ->with('status', 'Permohonan ditolak.');
    }

    private function reviewerIdentifier(Request $request): string
    {
        return $request->user('asprak')?->nim
            ?? $request->user('web')->username;
    }

    private function reviewQueueRoute(Request $request): string
    {
        return $request->user('asprak') !== null
            ? 'asprak.dashboard'
            : 'peminjaman.permohonan.index';
    }
}
