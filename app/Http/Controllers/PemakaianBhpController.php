<?php

namespace App\Http\Controllers;

use App\Models\BahanHabisPakai;
use App\Models\PemakaianBhp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PemakaianBhpController extends Controller
{
    public function create(): View
    {
        return view('pemakaian-bhp.create', [
            'bahan' => BahanHabisPakai::query()->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'bahan_habis_pakai_id' => ['required', 'integer', 'exists:bahan_habis_pakai,id'],
            'nama_praktikan' => ['required', 'string', 'max:100'],
            'kegiatan' => ['required', 'string', 'max:150'],
            'jumlah' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
        ], [
            'bahan_habis_pakai_id.required' => 'Pilih BHP yang digunakan.',
            'nama_praktikan.required' => 'Nama praktikan wajib diisi.',
            'kegiatan.required' => 'Kegiatan praktikum wajib diisi.',
            'jumlah.required' => 'Jumlah pemakaian wajib diisi.',
            'jumlah.gt' => 'Jumlah pemakaian harus lebih dari nol.',
        ]);

        DB::transaction(function () use ($data, $request): void {
            $material = BahanHabisPakai::query()
                ->whereKey($data['bahan_habis_pakai_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $updatedRows = BahanHabisPakai::query()
                ->whereKey($material->getKey())
                ->where('stok', '>=', $data['jumlah'])
                ->decrement('stok', $data['jumlah']);

            if ($updatedRows !== 1) {
                throw ValidationException::withMessages([
                    'jumlah' => "Stok {$material->nama} tidak mencukupi. Stok tersedia: {$material->stok} {$material->satuan}.",
                ]);
            }

            PemakaianBhp::query()->create([
                'bahan_habis_pakai_id' => $material->getKey(),
                'username' => $request->user()->username,
                'nama_praktikan' => $data['nama_praktikan'],
                'kegiatan' => $data['kegiatan'],
                'jumlah' => $data['jumlah'],
            ]);
        });

        return redirect()->route('bahan-habis-pakai.index')->with('status', 'Pemakaian BHP dicatat dan stok otomatis dikurangi.');
    }
}
