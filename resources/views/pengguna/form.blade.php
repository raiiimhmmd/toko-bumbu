@extends('layouts.app')
@php $baru = ! $user->exists; @endphp
@section('title', $baru ? 'Tambah akun kasir' : 'Ubah akun')

@section('content')
<form method="POST" action="{{ $baru ? route('pengguna.store') : route('pengguna.update', $user) }}" class="panel p-5 space-y-4 max-w-lg">
    @csrf
    @unless ($baru) @method('PUT') @endunless

    <x-field name="name" label="Nama lengkap" :value="$user->name" required />
    <x-field name="username" label="Nama pengguna" :value="$user->username" autocapitalize="none" required />
    <x-field name="password" label="{{ $baru ? 'Kata sandi' : 'Kata sandi baru' }}" type="password"
             :hint="$baru ? 'Minimal 6 karakter.' : 'Kosongkan jika tidak ingin mengganti sandi.'" :required="$baru" autocomplete="new-password" />
    <x-field name="password_confirmation" label="Ulangi kata sandi" type="password" autocomplete="new-password" />

    @unless ($baru)
        <label class="flex items-center gap-2 min-h-11">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" class="size-5 accent-pandan" @checked(old('is_active', $user->is_active))>
            <span>Akun aktif (bisa login)</span>
        </label>
        @error('is_active')<p class="field-error">{{ $message }}</p>@enderror
    @endunless

    <div class="flex gap-2 pt-2">
        <button class="btn btn-primary" type="submit">Simpan akun</button>
        <a href="{{ route('pengguna.index') }}" class="btn">Kembali</a>
    </div>
</form>
@endsection
