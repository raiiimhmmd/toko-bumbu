<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $cred = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('username', $cred['username'])->first();

        if ($user && ! $user->is_active) {
            throw ValidationException::withMessages(['username' => 'Akun ini dinonaktifkan. Hubungi admin toko.']);
        }

        if (! Auth::attempt(['username' => $cred['username'], 'password' => $cred['password'], 'is_active' => true], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['username' => 'Nama pengguna atau kata sandi salah.']);
        }

        $request->session()->regenerate();
        ActivityLogger::record('login', 'Login: '.$user->username, $user->id);

        return redirect()->intended(route($user->isAdmin() ? 'dashboard' : 'penjualan.create'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
