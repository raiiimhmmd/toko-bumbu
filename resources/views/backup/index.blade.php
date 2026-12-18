@extends('layouts.app')
@section('title', 'Backup dan log')

@section('content')
<div class="grid gap-6 lg:grid-cols-2 mb-8">
    <section class="panel p-5 space-y-3">
        <h2 class="text-xl font-semibold">Backup data</h2>
        <p class="text-tinta/70">Unduh seluruh data toko (barang, stok, transaksi, pengguna) ke satu file. Simpan di flashdisk atau penyimpanan lain, dan lakukan secara rutin.</p>
        <p class="text-sm">Backup terakhir: <strong>{{ $terakhir ? $terakhir->created_at->format('d/m/Y H:i') : 'belum pernah' }}</strong></p>
        <a href="{{ route('backup.unduh') }}" class="btn btn-primary">Unduh backup</a>
    </section>

    <section class="panel p-5">
        <form method="POST" action="{{ route('backup.restore') }}" enctype="multipart/form-data" class="space-y-3"
              onsubmit="return confirm('Restore akan MENIMPA seluruh data saat ini dengan isi file backup. Lanjutkan?')">
            @csrf
            <h2 class="text-xl font-semibold">Pulihkan dari backup</h2>
            <p class="text-tinta/70">Pakai hanya file backup yang diunduh dari aplikasi ini. Seluruh data saat ini akan diganti.</p>
            <div>
                <label for="file" class="label">File backup (.sql)</label>
                <input id="file" type="file" name="file" accept=".sql,text/plain" class="input pt-2" required>
                @error('file')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-start gap-2 min-h-11">
                <input type="checkbox" name="konfirmasi" value="1" class="size-5 mt-0.5 accent-pandan">
                <span>Saya paham data saat ini akan ditimpa.</span>
            </label>
            @error('konfirmasi')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            <button class="btn btn-danger" type="submit">Pulihkan data</button>
        </form>
    </section>
</div>

<section class="panel p-5 mb-8 space-y-3" aria-labelledby="h-arsip">
    <h2 id="h-arsip" class="text-xl font-semibold">Arsip untuk dibaca (PDF)</h2>
    <p class="text-tinta/70">Ringkasan, daftar stok, penjualan, dan pembelian dalam satu halaman rapi. Buka, klik <strong>Cetak</strong>, lalu pilih <strong>Simpan sebagai PDF</strong>. File PDF ini hanya untuk dibaca atau diarsipkan, <strong>tidak bisa dipakai untuk restore</strong>. Untuk memulihkan data, pakai backup di atas.</p>
    <form method="GET" action="{{ route('backup.arsip') }}" class="flex flex-col sm:flex-row sm:items-end gap-2">
        <div><label class="label" for="a-dari">Dari tanggal</label><input id="a-dari" type="date" name="dari" value="{{ now()->startOfMonth()->toDateString() }}" class="input"></div>
        <div><label class="label" for="a-sampai">Sampai tanggal</label><input id="a-sampai" type="date" name="sampai" value="{{ now()->toDateString() }}" class="input"></div>
        <button class="btn btn-primary" type="submit">Buka arsip</button>
    </form>
</section>

<h2 class="text-xl font-semibold mb-2">Log aktivitas</h2>
<div class="panel overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Keterangan</th></tr></thead>
        <tbody>
        @forelse ($logs as $l)
            <tr>
                <td class="whitespace-nowrap">{{ $l->created_at->format('d/m/Y H:i') }}</td>
                <td>{{ $l->user?->name ?? '-' }}</td>
                <td>{{ ucfirst($l->action) }}</td>
                <td>{{ $l->description }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="py-6 text-tinta/70">Belum ada aktivitas tercatat.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
