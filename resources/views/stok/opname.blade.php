@extends('layouts.app')
@section('title', 'Sesuaikan stok')

@section('content')
<form method="POST" action="{{ route('stok.opname.store', $product) }}" class="panel p-5 space-y-4 max-w-lg">
    @csrf
    <div>
        <p class="font-judul text-2xl font-semibold">{{ $product->name }}</p>
        <p class="text-tinta/70">{{ $product->code }}. Stok di sistem: <strong>{{ jumlah($product->stock) }} {{ $product->unit }}</strong></p>
    </div>
    <x-field name="physical" label="Stok fisik hasil hitung ({{ $product->unit }})" type="number" inputmode="decimal" min="0" step="any" :value="$product->stock" required />
    <x-field name="reason" label="Alasan penyesuaian" :value="null" placeholder="Contoh: selisih saat hitung ulang, barang rusak" maxlength="200" required />
    <div class="flex gap-2 pt-2">
        <button class="btn btn-primary" type="submit">Simpan penyesuaian</button>
        <a href="{{ route('stok.index') }}" class="btn">Kembali</a>
    </div>
</form>
@endsection
