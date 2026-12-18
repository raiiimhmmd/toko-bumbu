@php
    $u = auth()->user();
    $nav = $u->isAdmin()
        ? [
            ['Dashboard', 'dashboard', 'dashboard'],
            ['Penjualan', 'penjualan.create', 'penjualan*'],
            ['Riwayat transaksi', 'riwayat.index', 'riwayat*'],
            null,
            ['Stok', 'stok.index', 'stok*'],
            ['Barang', 'barang.index', 'barang*'],
            ['Kategori', 'kategori.index', 'kategori*'],
            null,
            ['Pembelian', 'pembelian.index', 'pembelian*'],
            ['Pemasok', 'pemasok.index', 'pemasok*'],
            ['Laporan', 'laporan.index', 'laporan*'],
            null,
            ['Pengguna', 'pengguna.index', 'pengguna*'],
            ['Backup dan log', 'backup.index', 'backup*'],
        ]
        : [
            ['Penjualan', 'penjualan.create', 'penjualan*'],
            ['Riwayat saya', 'riwayat.index', 'riwayat*'],
            ['Stok', 'stok.index', 'stok*'],
        ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', nama_toko()) - {{ nama_toko() }}</title>
    @if (logo_url())<link rel="icon" href="{{ logo_url() }}">@endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh" x-data="{ menu: false }" @keydown.escape.window="menu = false">

    {{-- Bilah atas (HP/tablet) --}}
    <header class="no-print lg:hidden sticky top-0 z-30 flex items-center gap-3 px-3 h-14 bg-permukaan border-b border-garis">
        <button type="button" class="btn btn-sm !min-h-11 !min-w-11" @click="menu = true" aria-label="Buka menu" :aria-expanded="menu">Menu</button>
        @if (logo_url())<img src="{{ logo_url() }}" alt="" class="h-8 w-auto object-contain shrink-0">@endif
        <span class="font-judul font-semibold text-lg truncate">@yield('title', nama_toko())</span>
    </header>

    {{-- Latar gelap saat menu terbuka di HP --}}
    <div x-show="menu" x-cloak class="no-print fixed inset-0 z-40 bg-tinta/40 lg:hidden" @click="menu = false"></div>

    <aside class="no-print fixed inset-y-0 left-0 z-50 w-64 bg-permukaan border-r border-garis flex flex-col transition-transform -translate-x-full lg:translate-x-0"
           :class="menu ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">
        <div class="px-4 py-2 min-h-14 flex items-center justify-between gap-2 border-b border-garis">
            <a href="{{ url('/') }}" class="flex items-center gap-2 min-w-0" aria-label="{{ nama_toko() }}, ke beranda">
                @include('partials.logo', ['ukuran' => 'kecil'])
            </a>
            <button type="button" class="lg:hidden btn btn-sm" @click="menu = false" aria-label="Tutup menu">Tutup</button>
        </div>

        <nav class="flex-1 overflow-y-auto p-3 space-y-1" aria-label="Menu utama">
            @foreach ($nav as $item)
                @if ($item === null)
                    <hr class="my-2 border-garis">
                @else
                    <a href="{{ route($item[1]) }}"
                       @class([
                           'flex items-center min-h-11 px-3 rounded-md font-semibold',
                           'bg-pandan text-white' => request()->routeIs($item[2]),
                           'hover:bg-latar' => ! request()->routeIs($item[2]),
                       ])
                       @if (request()->routeIs($item[2])) aria-current="page" @endif>{{ $item[0] }}</a>
                @endif
            @endforeach
        </nav>

        <div class="p-3 border-t border-garis">
            <p class="px-1 text-sm font-semibold truncate">{{ $u->name }}</p>
            <p class="px-1 text-sm text-tinta/70 mb-2">{{ $u->isAdmin() ? 'Admin' : 'Kasir' }}</p>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn w-full" type="submit">Keluar</button>
            </form>
        </div>
    </aside>

    <main class="lg:pl-64">
        <div class="px-4 py-5 lg:px-8 lg:py-7 max-w-6xl">
            <div class="hidden lg:flex items-start justify-between gap-4 mb-5 no-print">
                <h1 class="text-3xl font-bold">@yield('title', nama_toko())</h1>
                <div class="flex gap-2">@yield('actions')</div>
            </div>
            <div class="lg:hidden flex flex-wrap gap-2 mb-4 no-print">@yield('actions')</div>

            @if (session('ok'))
                <div class="no-print mb-4 border border-pandan/40 bg-pandan/5 px-4 py-3 text-pandan font-semibold" role="status">{{ session('ok') }}</div>
            @endif
            @if (session('warning'))
                <div class="no-print mb-4 border border-kunyit bg-kunyit/20 px-4 py-3 font-semibold" role="status">{{ session('warning') }}</div>
            @endif
            @if ($errors->any())
                <div class="no-print mb-4 border border-cabai/50 bg-cabai/5 px-4 py-3 text-cabai" role="alert">
                    @foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach
                </div>
            @endif

            @yield('content')
        </div>
    </main>
</body>
</html>
