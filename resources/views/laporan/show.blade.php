@extends('layouts.app')
@section('title', 'Laporan')
@section('actions')
    <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn">Ekspor CSV (Excel)</a>
    <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / simpan PDF</button>
@endsection

@section('content')
<nav class="no-print flex flex-wrap gap-2 mb-4" aria-label="Jenis laporan">
    @foreach (\App\Http\Controllers\ReportController::JENIS as $k => $nama)
        <a href="{{ route('laporan.show', ['jenis' => $k, 'dari' => $dari, 'sampai' => $sampai]) }}"
           @class(['btn btn-sm', 'btn-primary' => $k === $jenis]) @if ($k === $jenis) aria-current="page" @endif>{{ $nama }}</a>
    @endforeach
</nav>

<form method="GET" class="no-print flex flex-col sm:flex-row sm:items-end gap-2 mb-5">
    @if ($pakaiTanggal)
        <div><label class="label" for="dari">Dari tanggal</label><input id="dari" type="date" name="dari" value="{{ $dari }}" class="input"></div>
        <div><label class="label" for="sampai">Sampai tanggal</label><input id="sampai" type="date" name="sampai" value="{{ $sampai }}" class="input"></div>
    @else
        <label class="flex items-center gap-2 min-h-11">
            <input type="checkbox" name="menipis" value="1" class="size-5 accent-pandan" @checked($menipis)>
            <span>Hanya barang hampir habis</span>
        </label>
    @endif
    <button class="btn" type="submit">Tampilkan</button>
</form>

<div class="cetak-laporan">
    <div class="flex items-center gap-4 mb-6">
        @if (logo_url())
            <img src="{{ logo_url() }}" alt="" class="h-20 w-auto object-contain shrink-0 mix-blend-multiply">
        @endif
        <div class="min-w-0">
            <h2 class="text-2xl font-semibold">{{ $report['title'] }}</h2>
            <p class="text-tinta/70">
                {{ nama_toko() }},
                @if ($pakaiTanggal) periode {{ \Carbon\Carbon::parse($dari)->format('d/m/Y') }} sampai {{ \Carbon\Carbon::parse($sampai)->format('d/m/Y') }}.@else per {{ now()->format('d/m/Y H:i') }}.@endif
            </p>
        </div>
    </div>

    <dl class="grid gap-x-8 gap-y-2 sm:grid-cols-2 lg:grid-cols-3 mb-5">
        @foreach ($report['summary'] as [$label, $nilai, $tipe])
            <div class="border-t border-garis pt-2">
                <dt class="text-sm text-tinta/70">{{ $label }}</dt>
                <dd class="font-judul font-bold text-2xl tabular-nums">{{ $tipe === 'rp' ? rupiah($nilai) : number_format($nilai, 0, ',', '.') }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="panel overflow-x-auto">
        <table class="tbl">
            <thead>
                <tr>
                    @foreach ($report['columns'] as [$judul, $tipe])
                        <th @class(['num' => in_array($tipe, ['rp', 'qty'])])>{{ $judul }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
            @forelse ($report['rows'] as $row)
                <tr>
                    @foreach ($row as $i => $v)
                        @php $tipe = $report['columns'][$i][1]; @endphp
                        <td @class(['num' => in_array($tipe, ['rp', 'qty'])])>
                            @switch($tipe)
                                @case('rp') {{ rupiah($v) }} @break
                                @case('qty') {{ jumlah($v) }} @break
                                @case('date') {{ $v->format('d/m/Y') }} @break
                                @case('datetime') {{ $v->format('d/m/Y H:i') }} @break
                                @default {{ $v }}
                            @endswitch
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($report['columns']) }}" class="py-6 text-tinta/70">Tidak ada data pada periode ini. Ubah tanggal lalu tampilkan lagi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
