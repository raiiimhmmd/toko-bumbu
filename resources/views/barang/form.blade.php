@extends('layouts.app')
@php $baru = ! $product->exists; @endphp
@section('title', $baru ? 'Tambah barang' : 'Ubah barang')

@section('content')
<form method="POST" action="{{ $baru ? route('barang.store') : route('barang.update', $product) }}" class="panel p-5 grid gap-4 sm:grid-cols-2 max-w-3xl">
    @csrf
    @unless ($baru) @method('PUT') @endunless

    <x-field name="code" label="Kode barang" :value="$product->code" autocapitalize="characters" required />
    <x-field name="name" label="Nama barang" :value="$product->name" required />
    <x-select name="category_id" label="Kategori" :options="$categories->pluck('name', 'id')->all()" :value="$product->category_id" placeholder="Tanpa kategori" />
    <x-select name="unit" label="Satuan" :options="array_combine(\App\Models\Product::UNITS, \App\Models\Product::UNITS)" :value="$product->unit" required />
    <x-field name="buy_price" label="Harga beli (Rp)" type="number" inputmode="numeric" min="0" step="any" :value="$product->buy_price" required />
    <x-field name="sell_price" label="Harga jual (Rp)" type="number" inputmode="numeric" min="0" step="any" :value="$product->sell_price" required />
    <x-field name="min_stock" label="Stok minimum" type="number" inputmode="decimal" min="0" step="any" :value="$product->min_stock ?? 0"
             hint="Peringatan muncul saat stok sama dengan atau di bawah angka ini." required />
    @if ($baru)
        <x-field name="stock" label="Stok awal" type="number" inputmode="decimal" min="0" step="any" :value="0"
                 hint="Hanya untuk barang baru. Setelah itu, ubah stok lewat pembelian atau penyesuaian." />
    @else
        <div>
            <p class="label">Stok saat ini</p>
            <p class="min-h-11 flex items-center">{{ jumlah($product->stock) }} {{ $product->unit }}
                <a class="ml-3 underline" href="{{ route('stok.opname', $product) }}">Sesuaikan stok</a></p>
        </div>
    @endif

    <div class="sm:col-span-2 flex flex-wrap gap-2 pt-2">
        <button class="btn btn-primary" type="submit">Simpan barang</button>
        <a href="{{ route('barang.index') }}" class="btn">Kembali</a>
    </div>
</form>

@unless ($baru)
    <div class="panel p-5 mt-6 max-w-3xl flex flex-wrap items-center gap-3">
        <form method="POST" action="{{ route('barang.toggle', $product) }}">
            @csrf @method('PATCH')
            <button class="btn" type="submit">{{ $product->is_active ? 'Nonaktifkan barang' : 'Aktifkan barang' }}</button>
        </form>
        <form method="POST" action="{{ route('barang.destroy', $product) }}" onsubmit="return confirm(@js('Hapus '.$product->name.'? Jika sudah punya riwayat transaksi, barang hanya dinonaktifkan.'))">
            @csrf @method('DELETE')
            <button class="btn btn-danger" type="submit">Hapus barang</button>
        </form>
        <p class="text-sm text-tinta/70 basis-full">Barang yang sudah punya riwayat transaksi tidak dihapus permanen, hanya dinonaktifkan.</p>
    </div>
@endunless
@endsection
