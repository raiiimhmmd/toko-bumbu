@extends('layouts.app')
@section('title', 'Pemasok')
@section('actions')
    <a href="{{ route('pemasok.create') }}" class="btn btn-primary">Tambah pemasok</a>
@endsection

@section('content')
<div class="panel overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>Nama</th><th>Telepon</th><th>Alamat</th><th class="num">Pembelian</th><th></th></tr></thead>
        <tbody>
        @forelse ($suppliers as $s)
            <tr>
                <td class="font-semibold">{{ $s->name }}</td>
                <td>{{ $s->phone ?: '-' }}</td>
                <td>{{ $s->address ?: '-' }}</td>
                <td class="num">{{ $s->purchases_count }}</td>
                <td class="text-right whitespace-nowrap">
                    <a href="{{ route('pemasok.edit', $s) }}" class="btn btn-sm">Ubah</a>
                    <form method="POST" action="{{ route('pemasok.destroy', $s) }}" class="inline" onsubmit="return confirm(@js('Hapus pemasok '.$s->name.'?'))">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm" type="submit" @disabled($s->purchases_count > 0)>Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="py-6 text-tinta/70">Belum ada pemasok. Tambah pemasok pertama sebelum mencatat pembelian.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
