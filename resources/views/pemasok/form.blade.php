@extends('layouts.app')
@php $baru = ! $supplier->exists; @endphp
@section('title', $baru ? 'Tambah pemasok' : 'Ubah pemasok')

@section('content')
<form method="POST" action="{{ $baru ? route('pemasok.store') : route('pemasok.update', $supplier) }}" class="panel p-5 space-y-4 max-w-lg">
    @csrf
    @unless ($baru) @method('PUT') @endunless
    <x-field name="name" label="Nama pemasok" :value="$supplier->name" required />
    <x-field name="phone" label="Telepon" type="tel" inputmode="tel" :value="$supplier->phone" />
    <x-field name="address" label="Alamat" :value="$supplier->address" />
    <div class="flex gap-2 pt-2">
        <button class="btn btn-primary" type="submit">Simpan pemasok</button>
        <a href="{{ route('pemasok.index') }}" class="btn">Kembali</a>
    </div>
</form>
@endsection
