@extends('layouts.app')
@section('title', 'Penjualan')

@section('content')
<div x-data="pos({ products: @js($products), storeUrl: @js(route('penjualan.store')), csrf: @js(csrf_token()) })"
     @keydown.window="onKey($event)" class="pb-24 lg:pb-0">

    <div class="grid gap-5 lg:grid-cols-[1fr_380px] items-start">

        {{-- Kiri: cari dan pilih barang --}}
        <section aria-label="Daftar barang">
            <label for="cari" class="label">Cari barang</label>
            <input id="cari" x-ref="cari" x-model="q" @keydown.enter.prevent="addFirst()" type="search" autocomplete="off" autofocus
                   class="input" placeholder="Ketik nama atau kode, atau scan barcode">
            <p class="hidden lg:block text-sm text-tinta/70 mt-1">Tombol / untuk mencari, Enter menambah barang pertama, F2 ke pembayaran.</p>

            <div class="panel divide-y divide-garis mt-3">
                <template x-for="p in results" :key="p.id">
                    <button type="button" @click="add(p)" :disabled="p.stock <= 0"
                            class="w-full flex items-center justify-between gap-3 px-3 py-3 min-h-14 text-left hover:bg-latar disabled:opacity-50 disabled:cursor-not-allowed">
                        <span class="min-w-0">
                            <span class="block font-semibold truncate" x-text="p.name"></span>
                            <span class="block text-sm text-tinta/70" x-text="p.stock <= 0 ? p.code + ', stok habis' : p.code + ', stok ' + jml(p.stock) + ' ' + p.unit"></span>
                        </span>
                        <span class="tabular-nums shrink-0 text-right" x-text="rp(p.price) + ' / ' + p.unit"></span>
                    </button>
                </template>
                <p x-show="results.length === 0" class="p-6 text-tinta/70">Barang tidak ditemukan. Coba kode atau nama lain.</p>
            </div>
        </section>

        {{-- Kanan: struk --}}
        <div x-show="sheet" x-cloak class="fixed inset-0 z-30 bg-tinta/40 lg:hidden" @click="sheet = false"></div>

        <aside aria-label="Struk penjualan"
               class="fixed inset-x-0 bottom-0 z-40 max-h-[88dvh] overflow-y-auto transition-transform duration-200 lg:sticky lg:top-6 lg:max-h-none lg:overflow-visible"
               :class="sheet ? 'translate-y-0' : 'translate-y-full lg:translate-y-0'">
            <div class="struk border border-garis border-b-0 px-4 pt-4 pb-3 lg:pb-4">
                <div class="flex items-center justify-between mb-2">
                    <h2 class="font-judul text-xl font-semibold">Struk penjualan</h2>
                    <button type="button" class="lg:hidden btn btn-sm" @click="sheet = false">Tutup</button>
                </div>
                <div class="struk-garis"></div>

                <p x-show="cart.length === 0" class="py-6 text-tinta/70 font-sans">Struk masih kosong. Pilih barang dari daftar.</p>

                <template x-for="(i, idx) in cart" :key="i.id">
                    <div class="py-2 border-b border-dashed border-tinta/20" :class="lastAdded === i.id ? 'sorot' : ''">
                        <div class="flex justify-between gap-2">
                            <span class="truncate" x-text="i.name"></span>
                            <span class="tabular-nums shrink-0" x-text="rp(lineTotal(i))"></span>
                        </div>
                        <div class="flex items-center gap-2 mt-1">
                            <input type="text" x-model="i.qty" :inputmode="i.whole ? 'numeric' : 'decimal'"
                                   class="w-20 min-h-10 border border-garis px-2 text-right text-base font-struk" :aria-label="'Jumlah ' + i.name">
                            <span class="text-sm" x-text="i.unit + ' x ' + rp(i.price)"></span>
                            <button type="button" class="ml-auto min-h-10 px-2 underline text-sm font-sans" @click="remove(idx)" :aria-label="'Hapus ' + i.name">Hapus</button>
                        </div>
                        <p x-show="over(i)" class="text-cabai text-sm font-sans" x-text="'Stok ' + i.name + ' tersisa ' + jml(i.stock) + ' ' + i.unit + '. Kurangi jumlah.'"></p>
                    </div>
                </template>

                <div class="py-3 space-y-2" x-show="cart.length > 0">
                    <div class="flex justify-between"><span>Subtotal</span><span class="tabular-nums" x-text="rp(subtotal)"></span></div>
                    <div class="flex items-center justify-between gap-3">
                        <label for="diskon">Diskon (Rp)</label>
                        <input id="diskon" type="text" inputmode="numeric" x-model="diskon" placeholder="0"
                               class="w-32 min-h-10 border border-garis px-2 text-right text-base font-struk">
                    </div>
                    <div class="struk-garis"></div>
                    <div class="flex justify-between items-baseline pt-1">
                        <span class="text-lg">Total</span>
                        <span class="font-judul font-bold text-3xl tabular-nums" x-text="rp(total)"></span>
                    </div>
                </div>

                <div class="space-y-3 pt-1 font-sans" x-show="cart.length > 0">
                    <div>
                        <label for="metode" class="label">Metode pembayaran</label>
                        <select id="metode" x-model="metode" class="input">
                            <option value="tunai">Tunai</option>
                            <option value="transfer">Transfer (dicatat saja)</option>
                            <option value="qris">QRIS (dicatat saja)</option>
                        </select>
                    </div>

                    <div x-show="metode === 'tunai'">
                        <label for="bayar" class="label">Jumlah bayar (Rp)</label>
                        <input id="bayar" x-ref="bayar" type="text" inputmode="numeric" x-model="bayar" placeholder="0" class="input font-struk text-right"
                               @keydown.enter.prevent="simpan()">
                        <div class="flex flex-wrap gap-2 mt-2">
                            <button type="button" class="btn btn-sm" @click="pas()">Uang pas</button>
                            <button type="button" class="btn btn-sm" @click="tambahBayar(50000)">50.000</button>
                            <button type="button" class="btn btn-sm" @click="tambahBayar(100000)">100.000</button>
                        </div>
                        <p class="mt-2 font-struk" :class="kembali < 0 ? 'text-cabai' : ''"
                           x-text="kembali < 0 ? 'Kurang ' + rp(-kembali) : 'Kembalian ' + rp(kembali)"></p>
                    </div>

                    <p x-show="error" x-text="error" class="text-cabai font-semibold" role="alert"></p>

                    <div class="flex gap-2">
                        <button type="button" class="btn btn-primary flex-1" :disabled="!bisaSimpan" @click="simpan()"
                                x-text="saving ? 'Menyimpan...' : 'Simpan transaksi'"></button>
                        <button type="button" class="btn" @click="clear()">Kosongkan</button>
                    </div>
                </div>
                <p x-show="cart.length === 0 && error" x-text="error" class="text-cabai font-semibold font-sans" role="alert"></p>
            </div>
            <div class="struk-tepi"></div>
        </aside>
    </div>

    {{-- Bar tetap di HP --}}
    <div x-show="!sheet" class="lg:hidden fixed inset-x-0 bottom-0 z-30 bg-permukaan border-t border-garis px-3 pt-2 flex items-center gap-3"
         style="padding-bottom: max(0.5rem, env(safe-area-inset-bottom))">
        <div class="flex-1 min-w-0">
            <p class="text-sm text-tinta/70" x-text="count + ' barang'"></p>
            <p class="font-judul font-bold text-xl tabular-nums" x-text="rp(total)"></p>
        </div>
        <button type="button" class="btn btn-primary" @click="sheet = true">Lihat struk</button>
    </div>
</div>
@endsection
