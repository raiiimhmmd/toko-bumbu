<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('pengguna.index', ['users' => User::orderBy('role')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('pengguna.form', ['user' => new User(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'alpha_dash', 'max:50', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = User::create($data + ['role' => 'kasir', 'is_active' => true]);
        ActivityLogger::record('pengguna', "Tambah akun kasir {$user->username}");

        return redirect()->route('pengguna.index')->with('ok', "Akun {$user->username} tersimpan.");
    }

    public function edit(User $user): View
    {
        return view('pengguna.form', ['user' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'alpha_dash', 'max:50', Rule::unique('users', 'username')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $aktif = $request->boolean('is_active');
        if ($user->id === $request->user()->id && ! $aktif) {
            return back()->withInput()->withErrors(['is_active' => 'Anda tidak bisa menonaktifkan akun yang sedang dipakai.']);
        }

        $user->name = $data['name'];
        $user->username = $data['username'];
        $user->is_active = $aktif;
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();

        ActivityLogger::record('pengguna', "Ubah akun {$user->username}".(! empty($data['password']) ? ' (sandi direset)' : '').($aktif ? '' : ' (dinonaktifkan)'));

        return redirect()->route('pengguna.index')->with('ok', "Akun {$user->username} tersimpan.");
    }
}
