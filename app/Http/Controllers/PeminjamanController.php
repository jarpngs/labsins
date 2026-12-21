<?php

namespace App\Http\Controllers;

use App\Models\Peminjaman;
use App\Models\PeminjamanAlat;
use App\Services\AssetLoanAvailability;
use App\Services\WhatsAppNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PeminjamanController extends Controller
{
    public function index(): View
    {
        return view('peminjaman.index', [
            'peminjaman' => Peminjaman::query()
                ->with(['asisten', 'asprak', 'alatDipinjam.alat'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(20),
        ]);
    }

    public function create(AssetLoanAvailability $availability): View
    {
        $assetCatalog = $availability->catalogAssets();

        return view('peminjaman.create', [
            'alat' => $assetCatalog['bisaDipinjam'],
            'alatTidakBisaDipinjam' => $assetCatalog['tidakBisaDipinjam'],
        ]);
    }

    public function store(Request $request, AssetLoanAvailability $availability): RedirectResponse
    {
        $data = $request->validate([
            'nama_peminjam' => ['required', 'string', 'max:100'],
            'nomor_hp' => ['required', 'string', 'regex:/^[0-9+\-\s]{10,20}$/'],
            'keperluan' => ['required', 'string', 'max:200'],
            'tanggal_kembali' => ['required', 'date', 'after_or_equal:today'],
            'id_alat' => ['required', 'array', 'min:1'],
            'id_alat.*' => ['required', 'string', 'distinct', 'exists:alat_inventaris,id_alat'],
            'jumlah_alat' => ['nullable', 'array'],
            'jumlah_alat.*' => ['required', 'integer', 'min:1', 'max:999'],
        ], [
            'nama_peminjam.required' => 'Nama peminjam wajib diisi.',
            'nomor_hp.required' => 'Nomor WhatsApp wajib diisi.',
            'nomor_hp.regex' => 'Format nomor WhatsApp tidak valid.',
            'keperluan.required' => 'Keperluan peminjaman wajib diisi.',
            'tanggal_kembali.required' => 'Tanggal rencana kembali wajib diisi.',
            'tanggal_kembali.after_or_equal' => 'Tanggal kembali tidak boleh sebelum hari ini.',
            'id_alat.required' => 'Pilih minimal satu alat untuk dipinjam.',
            'id_alat.min' => 'Pilih minimal satu alat untuk dipinjam.',
            'id_alat.*.distinct' => 'Alat yang sama tidak boleh dipilih lebih dari satu kali.',
            'id_alat.*.exists' => 'Salah satu alat tidak lagi terdaftar di inventaris.',
        ]);

        DB::transaction(function () use ($data, $request, $availability): void {
            $assetIds = $data['id_alat'];
            $availability->lockAndAssertAvailable($assetIds, $data['jumlah_alat'] ?? []);

            $peminjaman = Peminjaman::query()->create([
                'username' => $request->user()->username,
                'nama_peminjam' => $data['nama_peminjam'],
                'nomor_hp' => $data['nomor_hp'],
                'keperluan' => $data['keperluan'],
                'tanggal_kembali' => $data['tanggal_kembali'],
            ]);

            $peminjaman->alatDipinjam()->createMany(
                collect($assetIds)->map(fn (string $assetId): array => [
                    'id_alat' => $assetId,
                    'jumlah' => (int) ($data['jumlah_alat'][$assetId] ?? 1),
                ])->all(),
            );
        });

        return redirect()->route('peminjaman.index')->with('status', 'Peminjaman alat berhasil dicatat.');
    }

    public function returnItem(
        PeminjamanAlat $peminjamanAlat,
        WhatsAppNotificationService $whatsApp,
    ): RedirectResponse {
        $notification = null;

        DB::transaction(function () use ($peminjamanAlat, &$notification): void {
            $item = PeminjamanAlat::query()
                ->whereKey($peminjamanAlat->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($item->dikembalikan_pada !== null) {
                throw ValidationException::withMessages([
                    'peminjaman' => 'Alat ini sudah ditandai telah dikembalikan.',
                ]);
            }

            $item->update(['dikembalikan_pada' => now()]);
            $notification = [
                'phone' => $item->peminjaman()->value('nomor_hp'),
                'name' => $item->peminjaman()->value('nama_peminjam'),
                'asset' => $item->alat()->value('nama_alat') ?? $item->id_alat,
            ];
        });

        $sent = false;
        if (is_array($notification) && filled($notification['phone'])) {
            $sent = $whatsApp->send(
                (string) $notification['phone'],
                "Terima kasih, {$notification['name']}. Pengembalian alat {$notification['asset']} melalui Labsins sudah tercatat. Kehadiran Anda tepat waktu sangat membantu kelancaran praktikum.",
            );
        }

        return redirect()->route('peminjaman.index')
            ->with('status', $sent
                ? 'Pengembalian alat berhasil dicatat dan ucapan terima kasih dikirim lewat WhatsApp.'
                : 'Pengembalian alat berhasil dicatat.');
    }
}
