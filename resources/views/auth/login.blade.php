<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - {{ nama_toko() }}</title>
    @if (logo_url())<link rel="icon" href="{{ logo_url() }}">@endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh flex items-center justify-center px-4 py-8">
    <div class="w-full max-w-sm">
        <h1 class="flex items-center justify-center gap-3 mb-3">
            @include('partials.logo', ['ukuran' => 'besar', 'blend' => true])
        </h1>
        <p class="text-tinta/70 mb-6 text-center">Masuk untuk mencatat penjualan dan mengelola stok.</p>

        <form method="POST" action="{{ url('/login') }}" class="panel p-5 space-y-4">
            @csrf
            <div>
                <label for="username" class="label">Nama pengguna</label>
                <input id="username" name="username" type="text" class="input" value="{{ old('username') }}"
                       autocomplete="username" autocapitalize="none" autofocus required>
                @error('username')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password" class="label">Kata sandi</label>
                <input id="password" name="password" type="password" class="input" autocomplete="current-password" required>
                @error('password')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-center gap-2 min-h-11">
                <input type="checkbox" name="remember" value="1" class="size-5 accent-pandan">
                <span>Ingat saya di perangkat ini</span>
            </label>
            <button type="submit" class="btn btn-primary w-full">Masuk</button>
        </form>
    </div>
</body>
</html>
