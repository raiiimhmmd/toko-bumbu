@extends('layouts.app')
@section('title', 'Pembelian')
@section('actions')
    <a href="{{ route('pembelian.create') }}" class="btn btn-primary">Catat pembelian</a>
@endsection

@section('content')
<div class="panel overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>No. pembelian</th><th>Tanggal</th><th>Pemasok</th><th>Dicatat oleh</th><th class="num">Total</th><th></th></tr></thead>
        <tbody>
        @forelse ($purchases as $p)
            <tr>
                <td class="font-semibold">{{ $p->purchase_no }}</td>
                <td class="whitespace-nowrap">{{ $p->purchased_at->format('d/m/Y') }}</td>
                <td>{{ $p->supplier->name }}</td>
                <td>{{ $p->user->name }}</td>
                <td class="num">{{ rupiah($p->total) }}</td>
                <td class="text-right"><a href="{{ route('pembelian.show', $p) }}" class="btn btn-sm">Detail</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-6 text-tinta/70">Belum ada pembelian. Catat barang masuk pertama.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $purchases->links() }}</div>
@endsection
