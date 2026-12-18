@extends('layouts.app')
@section('title', $sale->invoice_no)
@section('actions')
    <a href="{{ route('riwayat.index') }}" class="btn">Kembali</a>
    <a href="{{ route('penjualan.create') }}" class="btn">Transaksi baru</a>
    <button type="button" class="btn btn-primary" onclick="window.print()">Cetak struk</button>
@endsection

@section('content')
<div class="grid gap-6 lg:grid-cols-[auto_1fr] items-start">

    <div>
        <div class="struk cetak-struk border border-garis border-b-0 p-4 w-full" style="--lebar-struk: {{ $lebar }}mm; max-width: {{ $lebar === 58 ? '250px' : '340px' }}">
            @if (config('toko.logo_di_struk') && logo_url())
                <img src="{{ logo_url() }}" alt="" class="h-12 w-auto mx-auto mb-1 object-contain grayscale">
            @endif
            <p class="text-center font-judul text-xl font-bold">{{ nama_toko() }}</p>
            <p class="text-center text-sm">{{ $sale->invoice_no }}</p>
            <p class="text-center text-sm">{{ $sale->sold_at->format('d/m/Y H:i') }}, kasir {{ $sale->user->name }}</p>

            @if ($sale->isCancelled())
                <p class="text-center font-bold text-cabai border border-cabai my-2 py-1">DIBATALKAN</p>
            @endif

            <div class="struk-garis my-2"></div>
            @foreach ($sale->items as $it)
                <div class="mb-1.5">
                    <div class="flex justify-between gap-2"><span class="break-words min-w-0">{{ $it->product->name }}</span><span class="tabular-nums shrink-0">{{ rupiah($it->subtotal) }}</span></div>
                    <div class="text-xs">{{ jumlah($it->qty) }} {{ $it->product->unit }} x {{ rupiah($it->price) }}</div>
                </div>
            @endforeach
            <div class="struk-garis my-2"></div>

            <div class="flex justify-between"><span>Subtotal</span><span>{{ rupiah($sale->subtotal) }}</span></div>
            @if ($sale->discount > 0)<div class="flex justify-between"><span>Diskon</span><span>-{{ rupiah($sale->discount) }}</span></div>@endif
            <div class="flex justify-between font-bold text-base"><span>Total</span><span>{{ rupiah($sale->total) }}</span></div>
            <div class="flex justify-between"><span>Bayar ({{ $sale->payment_method }})</span><span>{{ rupiah($sale->paid) }}</span></div>
            <div class="flex justify-between"><span>Kembalian</span><span>{{ rupiah($sale->change) }}</span></div>
            <p class="text-center text-sm mt-3">Terima kasih sudah berbelanja.</p>
        </div>
        <div class="struk-tepi no-print" style="max-width: {{ $lebar === 58 ? '250px' : '340px' }}"></div>

        <p class="no-print text-sm mt-4">Lebar kertas:
            <a class="underline {{ $lebar === 80 ? 'font-bold' : '' }}" href="{{ route('riwayat.show', [$sale, 'lebar' => 80]) }}">80 mm</a>,
            <a class="underline {{ $lebar === 58 ? 'font-bold' : '' }}" href="{{ route('riwayat.show', [$sale, 'lebar' => 58]) }}">58 mm</a>
        </p>
    </div>

    <div class="no-print space-y-4 max-w-xl">
        @if ($sale->isCancelled())
            <div class="panel p-4 border-cabai/50">
                <h2 class="font-semibold text-lg mb-1">Transaksi dibatalkan</h2>
                <p>{{ $sale->cancelled_at->format('d/m/Y H:i') }} oleh {{ $sale->canceller?->name ?? '-' }}.</p>
                <p class="text-tinta/70">Alasan: {{ $sale->cancel_reason }}</p>
            </div>
        @elseif (auth()->user()->isAdmin())
            <form method="POST" action="{{ route('riwayat.batal', $sale) }}" class="panel p-4 space-y-3"
                  onsubmit="return confirm(@js('Batalkan '.$sale->invoice_no.'? Stok '.$sale->items->count().' barang akan dikembalikan. Aksi ini tidak bisa diurungkan.'))">
                @csrf
                <h2 class="font-semibold text-lg">Batalkan transaksi</h2>
                <p class="text-sm text-tinta/70">Transaksi yang sudah disimpan tidak bisa diedit. Jika ada kesalahan, batalkan lalu catat ulang.</p>
                <x-field name="reason" label="Alasan pembatalan" maxlength="200" required />
                <button class="btn btn-danger" type="submit">Batalkan transaksi</button>
            </form>
        @else
            <p class="text-tinta/70">Pembatalan transaksi hanya bisa dilakukan oleh admin.</p>
        @endif
    </div>
</div>
@endsection
