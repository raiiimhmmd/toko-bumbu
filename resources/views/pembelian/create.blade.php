@extends('layouts.app')
@section('title', 'Catat pembelian')

@section('content')
<div x-data="purchase({ products: @js($products), storeUrl: @js(route('pembelian.store')), csrf: @js(csrf_token()), today: @js(now()->toDateString()) })" class="max-w-4xl">

    <div class="panel p-4 grid gap-4 sm:grid-cols-2 mb-4">
        <div>
            <label for="supplier" class="label">Pemasok</label>
            <select id="supplier" x-model="supplier_id" class="input">
                <option value="">Pilih pemasok</option>
                @foreach ($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
            </select>
            @if ($suppliers->isEmpty())
                <p class="text-sm mt-1">Belum ada pemasok. <a class="underline" href="{{ route('pemasok.create') }}">Tambah pemasok</a> dulu.</p>
            @endif
        </div>
        <div>
            <label for="tgl" class="label">Tanggal pembelian</label>
            <input id="tgl" type="date" x-model="purchased_at" class="input">
        </div>
        <div class="sm:col-span-2">
            <label for="note" class="label">Catatan (boleh kosong)</label>
            <input id="note" type="text" x-model="note" maxlength="200" class="input">
        </div>
    </div>

    <div class="panel divide-y divide-garis">
        <template x-for="(row, i) in rows" :key="i">
            <div class="p-3 grid gap-2 sm:grid-cols-[1fr_7rem_9rem_auto] sm:items-end">
                <div>
                    <label class="label" :for="'barang' + i">Barang</label>
                    <select :id="'barang' + i" x-model="row.product_id" @change="pick(row)" class="input">
                        <option value="">Pilih barang</option>
                        <template x-for="p in products" :key="p.id"><option :value="p.id" x-text="p.code + ' ' + p.name + ' (' + p.unit + ')'"></option></template>
                    </select>
                </div>
                <div>
                    <label class="label" :for="'qty' + i">Jumlah</label>
                    <input :id="'qty' + i" type="text" inputmode="decimal" x-model="row.qty" class="input text-right" placeholder="0">
                </div>
                <div>
                    <label class="label" :for="'harga' + i">Harga beli (Rp)</label>
                    <input :id="'harga' + i" type="text" inputmode="numeric" x-model="row.buy_price" class="input text-right" placeholder="0">
                </div>
                <div class="flex items-center justify-between gap-3 sm:block sm:text-right">
                    <span class="tabular-nums sm:block sm:mb-1" x-text="rp(line(row))"></span>
                    <button type="button" class="btn btn-sm" @click="removeRow(i)" :disabled="rows.length === 1">Hapus baris</button>
                </div>
            </div>
        </template>
        <div class="p-3"><button type="button" class="btn" @click="addRow()">Tambah barang</button></div>
    </div>

    <label class="flex items-center gap-2 min-h-11 mt-4">
        <input type="checkbox" x-model="update_price" class="size-5 accent-pandan">
        <span>Perbarui harga beli barang sesuai pembelian ini</span>
    </label>

    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <p class="font-judul font-bold text-3xl tabular-nums" x-text="'Total ' + rp(total)"></p>
        <div class="flex gap-2">
            <a href="{{ route('pembelian.index') }}" class="btn">Batal</a>
            <button type="button" class="btn btn-primary" @click="simpan()" :disabled="saving" x-text="saving ? 'Menyimpan...' : 'Simpan pembelian'"></button>
        </div>
    </div>
    <p x-show="error" x-text="error" class="text-cabai font-semibold mt-3" role="alert"></p>
</div>
@endsection
