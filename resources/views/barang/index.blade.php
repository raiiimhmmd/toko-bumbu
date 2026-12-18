@extends('layouts.app')
@section('title', 'Barang')
@section('actions')
    <a href="{{ route('barang.create') }}" class="btn btn-primary">Tambah barang</a>
@endsection

@section('content')
<form method="GET" class="grid gap-2 sm:grid-cols-[1fr_auto_auto_auto] mb-4">
    <input type="search" name="q" value="{{ request('q') }}" class="input" placeholder="Cari nama atau kode barang" aria-label="Cari barang">
    <select name="kategori" class="input" aria-label="Kategori">
        <option value="">Semua kategori</option>
        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('kategori') == $c->id)>{{ $c->name }}</option>@endforeach
    </select>
    <select name="status" class="input" aria-label="Status">
        <option value="">Semua status</option>
        <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
        <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
    </select>
    <button class="btn" type="submit">Cari</button>
</form>

{{-- Desktop: tabel --}}
<div class="panel overflow-x-auto hidden md:block">
    <table class="tbl">
        <thead><tr><th>Kode</th><th>Nama</th><th>Kategori</th><th class="num">Harga beli</th><th class="num">Harga jual</th><th class="num">Stok</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($products as $p)
            <tr>
                <td>{{ $p->code }}</td>
                <td class="font-semibold">{{ $p->name }}</td>
                <td>{{ $p->category?->name ?? '-' }}</td>
                <td class="num">{{ rupiah($p->buy_price) }}</td>
                <td class="num">{{ rupiah($p->sell_price) }}</td>
                <td class="num">{{ jumlah($p->stock) }} {{ $p->unit }}</td>
                <td>@if ($p->is_active) @include('partials.badge-stok', ['p' => $p]) @else <span class="badge badge-bad">Nonaktif</span> @endif</td>
                <td class="text-right whitespace-nowrap">
                    <a href="{{ route('barang.edit', $p) }}" class="btn btn-sm">Ubah</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-tinta/70 py-6">Belum ada barang yang cocok. Tambah barang pertama atau ubah pencarian.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{-- HP: daftar baris --}}
<ul class="md:hidden panel divide-y divide-garis">
    @forelse ($products as $p)
        <li>
            <a href="{{ route('barang.edit', $p) }}" class="flex items-center justify-between gap-3 px-3 py-3 min-h-14">
                <div class="min-w-0">
                    <p class="font-semibold truncate">{{ $p->name }}</p>
                    <p class="text-sm text-tinta/70">{{ $p->code }}, {{ rupiah($p->sell_price) }}</p>
                </div>
                <div class="text-right shrink-0">
                    <p class="tabular-nums">{{ jumlah($p->stock) }} {{ $p->unit }}</p>
                    @if ($p->is_active) @include('partials.badge-stok', ['p' => $p]) @else <span class="badge badge-bad">Nonaktif</span> @endif
                </div>
            </a>
        </li>
    @empty
        <li class="px-4 py-6 text-tinta/70">Belum ada barang yang cocok.</li>
    @endforelse
</ul>

<div class="mt-4">{{ $products->links() }}</div>
@endsection
