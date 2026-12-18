@extends('layouts.app')
@php $admin = auth()->user()->isAdmin(); @endphp
@section('title', $admin ? 'Riwayat transaksi' : 'Riwayat saya')

@section('content')
<form method="GET" class="grid gap-2 sm:grid-cols-2 lg:grid-cols-[1fr_auto_auto_auto_auto_auto] mb-4">
    <input type="search" name="q" value="{{ request('q') }}" class="input" placeholder="Nomor transaksi" aria-label="Nomor transaksi">
    <input type="date" name="dari" value="{{ request('dari') }}" class="input" aria-label="Dari tanggal">
    <input type="date" name="sampai" value="{{ request('sampai') }}" class="input" aria-label="Sampai tanggal">
    @if ($admin)
        <select name="kasir" class="input" aria-label="Kasir">
            <option value="">Semua kasir</option>
            @foreach ($kasirs as $k)<option value="{{ $k->id }}" @selected(request('kasir') == $k->id)>{{ $k->name }}</option>@endforeach
        </select>
    @endif
    <select name="status" class="input" aria-label="Status">
        <option value="">Semua status</option>
        <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
        <option value="dibatalkan" @selected(request('status') === 'dibatalkan')>Dibatalkan</option>
    </select>
    <button class="btn" type="submit">Cari</button>
</form>

<div class="max-w-2xl mb-5">
    @include('partials.donut', ['chart' => $grafik])
</div>

<div class="panel overflow-x-auto hidden md:block">
    <table class="tbl">
        <thead><tr><th>No. transaksi</th><th>Waktu</th><th>Kasir</th><th>Metode</th><th class="num">Total</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($sales as $s)
            <tr>
                <td class="font-semibold">{{ $s->invoice_no }}</td>
                <td class="whitespace-nowrap">{{ $s->sold_at->format('d/m/Y H:i') }}</td>
                <td>{{ $s->user->name }}</td>
                <td>{{ ucfirst($s->payment_method) }}</td>
                <td class="num">{{ rupiah($s->total) }}</td>
                <td>@if ($s->isCancelled())<span class="badge badge-bad">Dibatalkan</span>@else<span class="badge badge-ok">Selesai</span>@endif</td>
                <td class="text-right"><a class="btn btn-sm" href="{{ route('riwayat.show', $s) }}">Lihat struk</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="py-6 text-tinta/70">Belum ada transaksi yang cocok.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<ul class="md:hidden panel divide-y divide-garis">
    @forelse ($sales as $s)
        <li>
            <a href="{{ route('riwayat.show', $s) }}" class="flex items-center justify-between gap-3 px-3 py-3 min-h-14">
                <span class="min-w-0">
                    <span class="block font-semibold truncate">{{ $s->invoice_no }}</span>
                    <span class="block text-sm text-tinta/70">{{ $s->sold_at->format('d/m H:i') }}, {{ $s->user->name }}</span>
                </span>
                <span class="text-right shrink-0">
                    <span class="block tabular-nums">{{ rupiah($s->total) }}</span>
                    @if ($s->isCancelled())<span class="badge badge-bad">Dibatalkan</span>@endif
                </span>
            </a>
        </li>
    @empty
        <li class="px-4 py-6 text-tinta/70">Belum ada transaksi yang cocok.</li>
    @endforelse
</ul>
<div class="mt-4">{{ $sales->links() }}</div>
@endsection
