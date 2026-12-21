<?php

namespace App\Http\Controllers;

use App\Models\Asprak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AsprakAuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::guard('asprak')->check()) {
            return redirect()->route('asprak.dashboard');
        }

        return view('auth.asprak-login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'nim' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'nim.required' => 'NIM wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $asprak = Asprak::query()->find($credentials['nim']);

        if (! $asprak || ! $asprak->aktif || ! Hash::check($credentials['password'], $asprak->password)) {
            return back()
                ->withErrors(['nim' => 'NIM atau kata sandi tidak sesuai, atau akun tidak aktif.'])
                ->onlyInput('nim');
        }

        Auth::guard('web')->logout();
        Auth::guard('asprak')->login($asprak);
        $request->session()->regenerate();

        return redirect()->intended(route('asprak.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('asprak')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('asprak.login')->with('status', 'Anda telah keluar dari halaman asprak.');
    }
}
