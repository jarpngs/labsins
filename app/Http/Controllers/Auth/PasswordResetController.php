<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Asisten;
use App\Models\Asprak;
use App\Notifications\AsprakPasswordResetCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use UnexpectedValueException;

class PasswordResetController extends Controller
{
    public function requestForm(string $broker): View
    {
        return view('auth.forgot-password', [
            'broker' => $broker,
            'accountLabel' => $this->accountLabel($broker),
        ]);
    }

    public function sendLink(Request $request, string $broker): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        if ($broker === 'asprak') {
            $asprak = Asprak::query()->where('email', $data['email'])->first();

            if ($asprak !== null) {
                $code = (string) random_int(100000, 999999);

                DB::table('asprak_password_reset_tokens')->updateOrInsert(
                    ['email' => $asprak->email],
                    [
                        'token' => Hash::make($code),
                        'created_at' => now(),
                    ],
                );

                try {
                    $asprak->notify(new AsprakPasswordResetCode($code));
                } catch (TransportExceptionInterface $exception) {
                    Log::warning('Pengiriman kode reset kata sandi asprak gagal.', [
                        'reason' => $exception->getMessage(),
                    ]);
                }

                return redirect()->route('password.reset', [
                    'broker' => 'asprak',
                    'token' => 'kode',
                ])->with('status', 'Kode pemulihan dikirim ke email asprak.');
            }

            return back()->with('status', 'Jika email terdaftar, kode pemulihan sudah dikirim.');
        }

        try {
            $status = Password::broker($broker)->sendResetLink($data);
        } catch (TransportExceptionInterface $exception) {
            Log::warning('Pengiriman tautan reset kata sandi gagal.', [
                'broker' => $broker,
                'reason' => $exception->getMessage(),
            ]);

            return back()->with('status', 'Permintaan reset diterima. Pengiriman email sedang terganggu, coba beberapa saat lagi.');
        }

        if (! in_array($status, [
            Password::RESET_LINK_SENT,
            Password::INVALID_USER,
            Password::RESET_THROTTLED,
        ], true)) {
            throw new UnexpectedValueException("Unexpected password reset link status [{$status}].");
        }

        return back()->with('status', 'Jika email tersebut terdaftar untuk akun ini, tautan reset akan segera dikirim.');
    }

    public function resetForm(string $broker, string $token): View
    {
        return view('auth.reset-password', [
            'broker' => $broker,
            'token' => $token,
            'accountLabel' => $this->accountLabel($broker),
        ]);
    }

    public function reset(Request $request, string $broker): RedirectResponse
    {
        if ($broker === 'asprak') {
            $data = $request->validate([
                'email' => ['required', 'email', 'max:255'],
                'code' => ['required', 'digits:6'],
                'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            ], [
                'code.required' => 'Kode pemulihan wajib diisi.',
                'code.digits' => 'Kode pemulihan harus terdiri dari 6 angka.',
            ]);

            $asprak = Asprak::query()->where('email', $data['email'])->first();
            $reset = $asprak !== null
                ? DB::table('asprak_password_reset_tokens')->where('email', $data['email'])->first()
                : null;

            $valid = $asprak !== null
                && $reset !== null
                && strtotime((string) $reset->created_at) >= now()->subHour()->timestamp
                && Hash::check($data['code'], $reset->token);

            if (! $valid) {
                return back()->withErrors([
                    'code' => 'Kode pemulihan salah atau sudah kedaluwarsa.',
                ])->onlyInput('email');
            }

            $asprak->forceFill([
                'password' => $data['password'],
            ])->setRememberToken(Str::random(60));
            $asprak->save();
            DB::table('asprak_password_reset_tokens')->where('email', $data['email'])->delete();

            return redirect()->route('asprak.login')
                ->with('status', 'Kata sandi berhasil diubah. Silakan masuk.');
        }

        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ]);

        $status = Password::broker($broker)->reset(
            $data,
            function (Asisten|Asprak $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                ])->setRememberToken(Str::random(60));

                $user->save();
            },
        );

        if (! in_array($status, [
            Password::PASSWORD_RESET,
            Password::INVALID_USER,
            Password::INVALID_TOKEN,
        ], true)) {
            throw new UnexpectedValueException("Unexpected password reset status [{$status}].");
        }

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors([
                'email' => 'Tautan reset kata sandi tidak valid atau sudah kedaluwarsa. Minta tautan baru.',
            ]);
        }

        $loginRoute = $broker === 'asprak' ? 'asprak.login' : 'login';

        return redirect()->route($loginRoute)
            ->with('status', 'Kata sandi berhasil diubah. Silakan masuk.');
    }

    private function accountLabel(string $broker): string
    {
        return match ($broker) {
            'asisten' => 'asisten laboratorium',
            'asprak' => 'asprak',
            default => throw new UnexpectedValueException("Unsupported password reset broker [{$broker}]."),
        };
    }
}
