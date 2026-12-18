@extends('layouts.app')
@section('title', 'Arsip data')
@section('actions')
    <a href="{{ route('backup.index') }}" class="btn">Kembali</a>
    <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / simpan PDF</button>
@endsection

@php
    $selesai = $sales->where('status', 'selesai');
    $aktif = $products->where('is_active', true);
@endphp

@section('content')
<form method="GET" class="no-print flex flex-col sm:flex-row sm:items-end gap-2 mb-5">
    <div><label class="label" for="dari">Dari tanggal</label><input id="dari" type="date" name="dari" value="{{ $dari->toDateString() }}" class="input"></div>
    <div><label class="label" for="sampai">Sampai tanggal</label><input id="sampai" type="date" name="sampai" value="{{ $sampai->toDateString() }}" class="input"></div>
    <button class="btn" type="submit">Tampilkan</button>
</form>

<div class="cetak-laporan">
    <div class="flex items-center gap-4 mb-6">
        @if (logo_url())
            <img src="{{ logo_url() }}" alt="" class="h-20 w-auto object-contain shrink-0 mix-blend-multiply">
        @endif
        <div class="min-w-0">
            <h2 class="text-3xl font-bold">Arsip data {{ nama_toko() }}</h2>
            <p class="text-tinta/70">
                Periode transaksi {{ $dari->format('d/m/Y') }} sampai {{ $sampai->format('d/m/Y') }}.
                Dicetak {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name }}.
            </p>
        </div>
    </div>

    <h3 class="text-xl font-semibold mb-2">Ringkasan</h3>
    <dl class="grid gap-x-8 gap-y-2 sm:grid-cols-2 lg:grid-cols-3 mb-8">
        @foreach ([
            ['Barang aktif', number_format($aktif->count(), 0, ',', '.')],
            ['Nilai stok (harga beli)', rupiah($aktif->sum(fn ($p) => $p->stock * $p->buy_price))],
            ['Transaksi penjualan selesai', number_format($selesai->count(), 0, ',', '.')],
            ['Total penjualan', rupiah($selesai->sum('total'))],
            ['Transaksi dibatalkan', number_format($sales->count() - $selesai->count(), 0, ',', '.')],
            ['Total pembelian', rupiah($purchases->sum('total'))],
        ] as [$label, $nilai])
            <div class="border-t border-garis pt-2">
                <dt class="text-sm text-tinta/70">{{ $label }}</dt>
                <dd class="font-judul font-bold text-2xl tabular-nums">{{ $nilai }}</dd>
            </div>
        @endforeach
    </dl>

    <h3 class="text-xl font-semibold mb-2">Daftar barang dan stok (per {{ now()->format('d/m/Y H:i') }})</h3>
    <div class="panel overflow-x-auto mb-8">
        <table class="tbl">
            <thead><tr><th>Kode</th><th>Nama</th><th>Kategori</th><th>Satuan</th><th class="num">Harga beli</th><th class="num">Harga jual</th><th class="num">Stok</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($products as $p)
                <tr>
                    <td>{{ $p->code }}</td>
                    <td class="font-semibold">{{ $p->name }}</td>
                    <td>{{ $p->category?->name ?? '-' }}</td>
                    <td>{{ $p->unit }}</td>
                    <td class="num">{{ rupiah($p->buy_price) }}</td>
                    <td class="num">{{ rupiah($p->sell_price) }}</td>
                    <td class="num">{{ jumlah($p->stock) }}</td>
                    <td>{{ $p->is_active ? $p->status_stok : 'Nonaktif' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-6 text-tinta/70">Belum ada barang.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <h3 class="text-xl font-semibold mb-2">Penjualan</h3>
    <div class="panel overflow-x-auto mb-8">
        <table class="tbl">
            <thead><tr><th>No. transaksi</th><th>Waktu</th><th>Kasir</th><th>Metode</th><th>Status</th><th class="num">Total</th></tr></thead>
            <tbody>
            @forelse ($sales as $s)
                <tr>
                    <td class="font-semibold">{{ $s->invoice_no }}</td>
                    <td class="whitespace-nowrap">{{ $s->sold_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $s->user->name }}</td>
                    <td>{{ ucfirst($s->payment_method) }}</td>
                    <td>{{ ucfirst($s->status) }}</td>
                    <td class="num">{{ rupiah($s->total) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-6 text-tinta/70">Tidak ada penjualan pada periode ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <h3 class="text-xl font-semibold mb-2">Pembelian</h3>
    <div class="panel overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>No. pembelian</th><th>Tanggal</th><th>Pemasok</th><th>Dicatat oleh</th><th class="num">Total</th></tr></thead>
            <tbody>
            @forelse ($purchases as $p)
                <tr>
                    <td class="font-semibold">{{ $p->purchase_no }}</td>
                    <td class="whitespace-nowrap">{{ $p->purchased_at->format('d/m/Y') }}</td>
                    <td>{{ $p->supplier->name }}</td>
                    <td>{{ $p->user->name }}</td>
                    <td class="num">{{ rupiah($p->total) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-6 text-tinta/70">Tidak ada pembelian pada periode ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
