@extends('layouts.app')
@section('title', 'Stok')
@section('actions')
    @if (auth()->user()->isAdmin())
        <a href="{{ route('stok.riwayat') }}" class="btn">Riwayat pergerakan stok</a>
    @endif
@endsection

@section('content')
<div class="max-w-2xl mb-5">
    @include('partials.donut', ['chart' => $grafik])
</div>

<form method="GET" class="flex flex-col sm:flex-row gap-2 mb-4">
    <input type="search" name="q" value="{{ request('q') }}" class="input sm:max-w-sm" placeholder="Cari nama atau kode barang" aria-label="Cari barang">
    <label class="flex items-center gap-2 min-h-11">
        <input type="checkbox" name="menipis" value="1" class="size-5 accent-pandan" @checked(request()->boolean('menipis'))>
        <span>Hanya yang menipis atau habis</span>
    </label>
    <button class="btn" type="submit">Terapkan</button>
</form>

<div class="panel divide-y divide-garis">
    @forelse ($products as $p)
        <div class="flex items-center gap-3 px-3 sm:px-4 py-3 min-h-14">
            <div class="min-w-0 flex-1">
                <p class="font-semibold truncate">{{ $p->name }}</p>
                <p class="text-sm text-tinta/70">{{ $p->code }}, minimum {{ jumlah($p->min_stock) }} {{ $p->unit }}</p>
            </div>
            <div class="hidden sm:block w-40 shrink-0">@include('partials.level', ['p' => $p])</div>
            <p class="tabular-nums text-right w-24 sm:w-28 shrink-0">{{ jumlah($p->stock) }} {{ $p->unit }}</p>
            <div class="w-20 text-right shrink-0">@include('partials.badge-stok', ['p' => $p])</div>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('stok.opname', $p) }}" class="btn btn-sm shrink-0">Sesuaikan</a>
            @endif
        </div>
    @empty
        <p class="p-6 text-tinta/70">Tidak ada barang yang cocok.</p>
    @endforelse
</div>
<div class="mt-4">{{ $products->links() }}</div>
@endsection
