<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\AsprakEmailVerificationController;
use App\Models\Asprak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AsprakAccountController extends Controller
{
    public function index(): View
    {
        return view('asprak-accounts.index', [
            'aspraks' => Asprak::query()->orderBy('nama_asprak')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('asprak-accounts.create');
    }

    public function editPassword(Asprak $asprak): View
    {
        return view('asprak-accounts.reset-password', [
            'asprak' => $asprak,
        ]);
    }

    public function store(
        Request $request,
        AsprakEmailVerificationController $emailVerification,
    ): RedirectResponse {
        $data = $request->validate([
            'nim' => ['required', 'string', 'max:30', 'unique:aspraks,nim'],
            'nama_asprak' => ['required', 'string', 'max:100'],
            'mata_kuliah' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:aspraks,email'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ], [
            'nim.required' => 'NIM wajib diisi.',
            'nim.unique' => 'NIM tersebut sudah memiliki akun asprak.',
            'nama_asprak.required' => 'Nama asprak wajib diisi.',
            'mata_kuliah.required' => 'Mata kuliah yang diampu wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah digunakan oleh akun asprak lain.',
            'password.required' => 'Kata sandi awal wajib diisi.',
            'password.min' => 'Kata sandi harus berisi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        $asprak = Asprak::query()->create([
            'nim' => $data['nim'],
            'nama_asprak' => $data['nama_asprak'],
            'mata_kuliah' => $data['mata_kuliah'],
            'email' => $data['email'],
            'password' => $data['password'],
            'aktif' => false,
        ]);

        try {
            $emailVerification->sendVerificationCode($asprak);
            $status = 'Akun asprak dibuat. Kode verifikasi dikirim ke email asprak.';
        } catch (TransportExceptionInterface $exception) {
            $status = 'Akun asprak dibuat, tetapi pengiriman kode verifikasi email sedang terganggu.';
        }

        return redirect()->route('asprak.verify-email', [
            'nim' => $asprak->nim,
            'email' => $asprak->email,
        ])->with('status', $status);
    }

    public function updatePassword(Request $request, Asprak $asprak): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi harus berisi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        $asprak->update([
            'password' => $data['password'],
        ]);

        return redirect()->route('asprak-akun.index')
            ->with('status', "Kata sandi akun {$asprak->nim} berhasil diatur ulang.");
    }

    public function destroy(Asprak $asprak): RedirectResponse
    {
        $asprak->delete();

        return redirect()->route('asprak-akun.index')
            ->with('status', "Akun asprak {$asprak->nim} berhasil dihapus.");
    }
}
