<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Asprak;
use App\Notifications\AsprakEmailVerificationCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AsprakEmailVerificationController extends Controller
{
    public function create(Request $request): View
    {
        return view('auth.verify-asprak-email', [
            'nim' => $request->query('nim'),
            'email' => $request->query('email'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nim' => ['required', 'string', 'max:30', 'exists:aspraks,nim'],
            'code' => ['required', 'digits:6'],
        ], [
            'nim.required' => 'NIM wajib diisi.',
            'nim.exists' => 'Akun asprak tidak ditemukan.',
            'code.required' => 'Kode verifikasi wajib diisi.',
            'code.digits' => 'Kode verifikasi harus terdiri dari 6 angka.',
        ]);

        $asprak = Asprak::query()->findOrFail($data['nim']);
        $verification = DB::table('asprak_email_verifications')
            ->where('nim', $asprak->nim)
            ->first();

        if (! $verification
            || now()->greaterThan($verification->expires_at)
            || ! Hash::check($data['code'], $verification->code)) {
            return back()->withErrors([
                'code' => 'Kode verifikasi salah atau sudah kedaluwarsa.',
            ])->onlyInput('nim');
        }

        $asprak->forceFill([
            'email_verified_at' => now(),
            'aktif' => true,
        ])->save();

        DB::table('asprak_email_verifications')->where('nim', $asprak->nim)->delete();

        return redirect()->route('asprak.login')
            ->with('status', 'Email berhasil diverifikasi. Akun asprak sudah aktif.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nim' => ['required', 'string', 'max:30', 'exists:aspraks,nim'],
        ]);

        $asprak = Asprak::query()->findOrFail($data['nim']);

        if ($asprak->email_verified_at !== null) {
            return redirect()->route('asprak.login')
                ->with('status', 'Email akun asprak sudah diverifikasi.');
        }

        try {
            $code = $this->sendVerificationCode($asprak);
        } catch (TransportExceptionInterface $exception) {
            Log::warning('Pengiriman kode verifikasi asprak gagal.', [
                'nim' => $asprak->nim,
                'reason' => $exception->getMessage(),
            ]);

            return back()->with('status', 'Pengiriman kode sedang terganggu. Coba lagi beberapa saat.');
        }

        return back()->with('status', 'Kode verifikasi baru sudah dikirim ke email asprak.');
    }

    public function sendVerificationCode(Asprak $asprak): string
    {
        $code = (string) random_int(100000, 999999);

        DB::table('asprak_email_verifications')->updateOrInsert(
            ['nim' => $asprak->nim],
            [
                'email' => $asprak->email,
                'code' => Hash::make($code),
                'expires_at' => now()->addHour(),
                'created_at' => now(),
            ],
        );

        $asprak->notify(new AsprakEmailVerificationCode($code));

        return $code;
    }
}
