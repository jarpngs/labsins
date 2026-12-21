<?php

namespace App\Http\Controllers;

use App\Models\BahanHabisPakai;
use App\Models\PemakaianBhp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BahanHabisPakaiController extends Controller
{
    public function index(): View
    {
        return view('bahan-habis-pakai.index', [
            'bahan' => BahanHabisPakai::query()->orderBy('nama')->get(),
            'riwayat' => PemakaianBhp::query()
                ->with(['bahanHabisPakai', 'asisten'])
                ->orderByDesc('waktu_pemakaian')
                ->orderByDesc('id')
                ->paginate(20),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100', 'unique:bahan_habis_pakai,nama'],
            'satuan' => ['required', 'string', 'max:30'],
            'stok' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'stok_minimum' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
        ], [
            'nama.required' => 'Nama BHP wajib diisi.',
            'nama.unique' => 'Nama BHP sudah terdaftar.',
            'satuan.required' => 'Satuan BHP wajib diisi.',
            'stok.required' => 'Stok awal wajib diisi.',
            'stok_minimum.required' => 'Batas stok minimum wajib diisi.',
        ]);

        BahanHabisPakai::query()->create($data);

        return redirect()->route('bahan-habis-pakai.index')->with('status', 'Data BHP berhasil ditambahkan.');
    }

    public function restock(Request $request, BahanHabisPakai $bahanHabisPakai): RedirectResponse
    {
        $data = $request->validate([
            'jumlah' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
        ], [
            'jumlah.required' => 'Jumlah penambahan stok wajib diisi.',
            'jumlah.gt' => 'Jumlah penambahan stok harus lebih dari nol.',
        ]);

        DB::transaction(function () use ($bahanHabisPakai, $data): void {
            $material = BahanHabisPakai::query()
                ->whereKey($bahanHabisPakai->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $stokMaksimumDalamPerseratus = 999999999999;
            $stokSekarangDalamPerseratus = (int) round((float) $material->stok * 100);
            $jumlahTambahanDalamPerseratus = (int) round((float) $data['jumlah'] * 100);

            if ($stokSekarangDalamPerseratus + $jumlahTambahanDalamPerseratus > $stokMaksimumDalamPerseratus) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Penambahan melebihi kapasitas maksimum stok yang dapat dicatat.',
                ]);
            }

            $material->increment('stok', $data['jumlah']);
        });

        return redirect()->route('bahan-habis-pakai.index')->with('status', 'Stok BHP berhasil ditambahkan.');
    }
}
