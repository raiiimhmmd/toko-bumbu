@extends('layouts.app')
@section('title', $purchase->purchase_no)
@section('actions')
    <a href="{{ route('pembelian.index') }}" class="btn">Kembali</a>
@endsection

@section('content')
<p class="mb-4">{{ $purchase->purchased_at->format('d/m/Y') }}, {{ $purchase->supplier->name }}, dicatat oleh {{ $purchase->user->name }}.
    @if ($purchase->note)<br><span class="text-tinta/70">Catatan: {{ $purchase->note }}</span>@endif</p>

<div class="panel overflow-x-auto max-w-3xl">
    <table class="tbl">
        <thead><tr><th>Barang</th><th class="num">Jumlah</th><th class="num">Harga beli</th><th class="num">Subtotal</th></tr></thead>
        <tbody>
        @foreach ($purchase->items as $it)
            <tr>
                <td class="font-semibold">{{ $it->product->name }}</td>
                <td class="num">{{ jumlah($it->qty) }} {{ $it->product->unit }}</td>
                <td class="num">{{ rupiah($it->buy_price) }}</td>
                <td class="num">{{ rupiah($it->subtotal) }}</td>
            </tr>
        @endforeach
        </tbody>
        <tfoot><tr><td colspan="3" class="px-3 py-3 text-right font-semibold">Total</td><td class="px-3 py-3 text-right font-bold">{{ rupiah($purchase->total) }}</td></tr></tfoot>
    </table>
</div>
@endsection
