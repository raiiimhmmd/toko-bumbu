@extends('layouts.app')
@section('title', 'Riwayat pergerakan stok')

@section('content')
<form method="GET" class="flex flex-col sm:flex-row gap-2 mb-4">
    <select name="barang" class="input sm:max-w-sm" aria-label="Barang">
        <option value="">Semua barang</option>
        @foreach ($products as $p)<option value="{{ $p->id }}" @selected(request('barang') == $p->id)>{{ $p->code }} {{ $p->name }}</option>@endforeach
    </select>
    <button class="btn" type="submit">Terapkan</button>
</form>

<div class="panel overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>Waktu</th><th>Barang</th><th>Jenis</th><th class="num">Perubahan</th><th class="num">Stok akhir</th><th>Referensi / alasan</th><th>Oleh</th></tr></thead>
        <tbody>
        @forelse ($rows as $m)
            <tr>
                <td class="whitespace-nowrap">{{ $m->created_at->format('d/m/Y H:i') }}</td>
                <td class="font-semibold">{{ $m->product->name }}</td>
                <td>{{ ucfirst($m->type) }}</td>
                <td class="num {{ $m->qty < 0 ? 'text-cabai' : 'text-pandan' }}">{{ $m->qty > 0 ? '+' : '' }}{{ jumlah($m->qty) }}</td>
                <td class="num">{{ jumlah($m->stock_after) }} {{ $m->product->unit }}</td>
                <td>{{ $m->reference }}{{ $m->reference && $m->reason ? ': ' : '' }}{{ $m->reason }}</td>
                <td>{{ $m->user?->name ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="py-6 text-tinta/70">Belum ada pergerakan stok.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $rows->links() }}</div>
@endsection
