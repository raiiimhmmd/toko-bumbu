@extends('layouts.app')
@section('title', 'Kategori barang')

@section('content')
<form method="POST" action="{{ route('kategori.store') }}" class="flex flex-col sm:flex-row gap-2 mb-5 max-w-xl">
    @csrf
    <div class="flex-1">
        <label for="name" class="label">Kategori baru</label>
        <input id="name" name="name" class="input" value="{{ old('name') }}" placeholder="Contoh: Rempah Bubuk" required>
    </div>
    <button class="btn btn-primary sm:self-end" type="submit">Simpan kategori</button>
</form>

<div class="panel divide-y divide-garis max-w-xl">
    @forelse ($categories as $c)
        <div class="flex flex-wrap items-center gap-2 p-3">
            <form method="POST" action="{{ route('kategori.update', $c) }}" class="flex flex-1 min-w-48 gap-2">
                @csrf @method('PUT')
                <input name="name" value="{{ $c->name }}" class="input" aria-label="Nama kategori {{ $c->name }}">
                <button class="btn" type="submit">Simpan</button>
            </form>
            <span class="text-sm text-tinta/70 w-20">{{ $c->products_count }} barang</span>
            <form method="POST" action="{{ route('kategori.destroy', $c) }}" onsubmit="return confirm(@js('Hapus kategori '.$c->name.'?'))">
                @csrf @method('DELETE')
                <button class="btn btn-sm" type="submit" @disabled($c->products_count > 0)>Hapus</button>
            </form>
        </div>
    @empty
        <p class="p-5 text-tinta/70">Belum ada kategori. Tambah kategori pertama di atas.</p>
    @endforelse
</div>
@endsection
