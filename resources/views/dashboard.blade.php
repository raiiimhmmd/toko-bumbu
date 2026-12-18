@extends('layouts.app')
@section('title', 'Dashboard')
@section('actions')
    <a href="{{ route('penjualan.create') }}" class="btn btn-primary">Catat penjualan</a>
@endsection

@section('content')
{{-- Yang perlu ditindak lebih dulu: stok menipis --}}
<section class="panel mb-6" aria-labelledby="h-menipis">
    <div class="flex items-center justify-between gap-3 px-4 py-3 border-b border-garis">
        <h2 id="h-menipis" class="text-xl font-semibold">
            @if ($jumlahMenipis > 0) {{ $jumlahMenipis }} barang perlu dipesan ulang @else Stok semua barang aman @endif
        </h2>
        @if ($jumlahMenipis > 0)
            <a href="{{ route('stok.index', ['menipis' => 1]) }}" class="btn btn-sm">Lihat semua</a>
        @endif
    </div>
    @forelse ($menipis as $p)
        <div class="flex items-center gap-3 px-4 py-3 border-b border-garis last:border-b-0 min-h-14">
            <div class="min-w-0 flex-1">
                <p class="font-semibold truncate">{{ $p->name }}</p>
                <p class="text-sm text-tinta/70">{{ $p->code }}, minimum {{ jumlah($p->min_stock) }} {{ $p->unit }}</p>
            </div>
            <div class="w-24 sm:w-40 shrink-0">@include('partials.level', ['p' => $p])</div>
            <p class="tabular-nums w-24 text-right shrink-0">{{ jumlah($p->stock) }} {{ $p->unit }}</p>
            @include('partials.badge-stok', ['p' => $p])
        </div>
    @empty
        <p class="px-4 py-6 text-tinta/70">Tidak ada barang di bawah stok minimum.</p>
    @endforelse
</section>

<div class="grid gap-4 lg:grid-cols-2 mb-6">
    @include('partials.donut', ['chart' => $grafikStok])
    @include('partials.donut', ['chart' => $grafikTerlaris])
</div>

<div class="grid gap-6 lg:grid-cols-[1fr_1.4fr]">
    <section aria-labelledby="h-hari">
        <h2 id="h-hari" class="text-lg font-semibold mb-2">Penjualan hari ini</h2>
        <p class="font-judul font-bold text-4xl tabular-nums">{{ rupiah($totalHariIni) }}</p>
        <p class="text-tinta/70 mt-1">{{ $jumlahHariIni }} transaksi selesai</p>

        <h2 class="text-lg font-semibold mt-6 mb-2">Transaksi terbaru</h2>
        <ul class="panel divide-y divide-garis">
            @forelse ($terbaru as $s)
                <li>
                    <a href="{{ route('riwayat.show', $s) }}" class="flex items-center justify-between gap-3 px-4 py-3 min-h-14 hover:bg-latar">
                        <span class="min-w-0">
                            <span class="block font-semibold truncate">{{ $s->invoice_no }}</span>
                            <span class="block text-sm text-tinta/70">{{ $s->sold_at->format('H:i') }}, {{ $s->user->name }}</span>
                        </span>
                        <span class="text-right tabular-nums">
                            {{ rupiah($s->total) }}
                            @if ($s->isCancelled())<span class="badge badge-bad ml-1">Batal</span>@endif
                        </span>
                    </a>
                </li>
            @empty
                <li class="px-4 py-6 text-tinta/70">Belum ada transaksi. Mulai dari menu Penjualan.</li>
            @endforelse
        </ul>
    </section>

    <section aria-labelledby="h-grafik">
        <h2 id="h-grafik" class="text-lg font-semibold mb-2">Penjualan 7 hari terakhir</h2>
        <div class="panel p-4">
            <div class="flex items-end gap-2 h-56" role="img" aria-label="Grafik batang penjualan 7 hari terakhir">
                @foreach ($grafik as $g)
                    <div class="flex-1 min-w-0 h-full flex flex-col justify-end items-center gap-1">
                        <span class="text-[11px] tabular-nums text-tinta/70 truncate max-w-full">{{ $g['nilai'] > 0 ? number_format($g['nilai'] / 1000, 0, ',', '.').'rb' : '' }}</span>
                        <div class="w-full bg-pandan" style="height: {{ max(2, round($g['nilai'] / $maks * 85)) }}%"></div>
                    </div>
                @endforeach
            </div>
            <div class="flex gap-2 mt-2">
                @foreach ($grafik as $g)
                    <div class="flex-1 min-w-0 text-center text-xs text-tinta/70">{{ $g['label'] }}</div>
                @endforeach
            </div>
        </div>
    </section>
</div>
@endsection
