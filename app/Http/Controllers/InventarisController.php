<?php

namespace App\Http\Controllers;

use App\Models\AlatInventaris;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class InventarisController extends Controller
{
    public function index(): View
    {
        return view('inventaris.index', [
            'alat' => AlatInventaris::query()->orderBy('id_alat')->get(),
        ]);
    }

    public function create(): View
    {
        return view('inventaris.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_alat' => ['required', 'string', 'max:50', Rule::unique('alat_inventaris', 'id_alat')],
            'nama_alat' => ['required', 'string', 'max:100'],
            'lokasi_meja' => ['required', 'string', 'max:50'],
            'bisa_dipinjam' => ['nullable', 'boolean'],
            'jumlah_alat' => ['nullable', 'integer', 'min:1', 'max:999'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'id_alat.required' => 'ID alat wajib diisi.',
            'id_alat.max' => 'ID alat maksimal 50 karakter.',
            'id_alat.unique' => 'ID alat tersebut sudah terdaftar.',
            'nama_alat.required' => 'Nama alat wajib diisi.',
            'nama_alat.max' => 'Nama alat maksimal 100 karakter.',
            'lokasi_meja.required' => 'Lokasi alat wajib diisi.',
            'lokasi_meja.max' => 'Lokasi alat maksimal 50 karakter.',
            'jumlah_alat.required' => 'Jumlah alat wajib diisi.',
            'jumlah_alat.min' => 'Jumlah alat minimal 1 pcs.',
            'foto.image' => 'Foto alat harus berupa gambar.',
            'foto.mimes' => 'Foto alat harus berformat JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto alat maksimal 4 MB.',
        ]);

        $foto = $data['foto'] ?? null;
        unset($data['foto']);

        $fotoPath = null;
        if ($foto !== null) {
            $fotoPath = $foto->storePublicly('alat', 'public');

            if (! is_string($fotoPath)) {
                throw new RuntimeException('Foto inventaris gagal disimpan ke penyimpanan publik.');
            }
        }

        AlatInventaris::query()->create([
            ...$data,
            'bisa_dipinjam' => $request->boolean('bisa_dipinjam'),
            'jumlah_alat' => (int) ($data['jumlah_alat'] ?? 1),
            'foto_path' => $fotoPath,
        ]);

        return redirect()->route('inventaris.index')->with('status', 'Data alat berhasil ditambahkan.');
    }

    public function edit(AlatInventaris $alatInventaris): View
    {
        return view('inventaris.edit', [
            'alat' => $alatInventaris,
        ]);
    }

    public function update(Request $request, AlatInventaris $alatInventaris): RedirectResponse
    {
        $data = $request->validate([
            'nama_alat' => ['required', 'string', 'max:100'],
            'lokasi_meja' => ['required', 'string', 'max:50'],
            'bisa_dipinjam' => ['nullable', 'boolean'],
            'jumlah_alat' => ['nullable', 'integer', 'min:1', 'max:999'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'nama_alat.required' => 'Nama alat wajib diisi.',
            'nama_alat.max' => 'Nama alat maksimal 100 karakter.',
            'lokasi_meja.required' => 'Lokasi alat wajib diisi.',
            'lokasi_meja.max' => 'Lokasi alat maksimal 50 karakter.',
            'foto.image' => 'Foto alat harus berupa gambar.',
            'foto.mimes' => 'Foto alat harus berformat JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto alat maksimal 4 MB.',
        ]);

        $foto = $data['foto'] ?? null;
        unset($data['foto']);

        $fotoPath = null;
        if ($foto !== null) {
            $fotoPath = $foto->storePublicly('alat', 'public');

            if (! is_string($fotoPath)) {
                throw new RuntimeException('Foto inventaris gagal disimpan ke penyimpanan publik.');
            }
        }

        $fotoPathSebelumnya = $alatInventaris->foto_path;
        $alatInventaris->update([
            ...$data,
            'bisa_dipinjam' => $request->boolean('bisa_dipinjam'),
            'jumlah_alat' => (int) ($data['jumlah_alat'] ?? $alatInventaris->jumlah_alat),
            ...($fotoPath !== null ? ['foto_path' => $fotoPath] : []),
        ]);

        if ($fotoPath !== null && $fotoPathSebelumnya !== null
            && ! Storage::disk('public')->delete($fotoPathSebelumnya)) {
            Log::warning('Foto inventaris lama gagal dihapus setelah penggantian.', [
                'id_alat' => $alatInventaris->id_alat,
            ]);
        }

        return redirect()->route('inventaris.index')->with('status', 'Status peminjaman alat berhasil diperbarui.');
    }

    public function labels(): View
    {
        return view('inventaris.labels', [
            'alat' => AlatInventaris::query()->orderBy('id_alat')->get(),
        ]);
    }
}
