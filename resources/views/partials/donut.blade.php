{{-- Grafik lingkaran (SVG murni, tanpa library).
     Pakai: @include('partials.donut', ['chart' => ['judul' => '...', 'pusat' => 'Total', 'segmen' => [[label, nilai, tipe('rp'|'qty'|'num'), warna?], ...]]]) --}}
@php
    $palet = ['#1F6B4F', '#E2A31B', '#C4352B', '#7B4A2D', '#5B8DB8', '#8FA89B', '#B58AA5'];
    $segmen = collect($chart['segmen'])->filter(fn ($s) => $s[1] > 0)->values();
    $total = $segmen->sum(fn ($s) => $s[1]);
    $tipeUtama = $segmen->first()[2] ?? 'num';
    $format = fn ($nilai, $tipe) => match ($tipe) {
        'rp' => rupiah($nilai),
        'qty' => jumlah($nilai),
        default => number_format($nilai, 0, ',', '.'),
    };
    $pusatNilai = $tipeUtama === 'rp' ? rupiah_ringkas($total) : $format($total, $tipeUtama);
    $offset = 25; // mulai dari jam 12
@endphp
<figure class="panel p-4 break-inside-avoid">
    <figcaption class="font-semibold mb-3">{{ $chart['judul'] }}</figcaption>

    @if ($total <= 0)
        <p class="text-tinta/70 py-6">Belum ada data untuk grafik ini pada periode yang dipilih.</p>
    @else
        <div class="flex flex-col sm:flex-row items-center gap-5">
            <svg viewBox="0 0 42 42" class="w-44 h-44 shrink-0" role="img"
                 aria-label="Grafik lingkaran: {{ $segmen->map(fn ($s) => $s[0].' '.number_format($s[1] / $total * 100, 1, ',', '.').' persen')->implode(', ') }}">
                <circle cx="21" cy="21" r="15.91549" fill="none" stroke="#E7E9E3" stroke-width="6"></circle>
                @foreach ($segmen as $i => $s)
                    @php
                        $pct = $s[1] / $total * 100;
                        $warna = $s[3] ?? $palet[$i % count($palet)];
                    @endphp
                    <circle cx="21" cy="21" r="15.91549" fill="none" stroke="{{ $warna }}" stroke-width="6"
                            stroke-dasharray="{{ round($pct, 3) }} {{ round(100 - $pct, 3) }}" stroke-dashoffset="{{ round($offset, 3) }}"></circle>
                    @php $offset -= $pct; @endphp
                @endforeach
                <text x="21" y="20" text-anchor="middle" font-size="3" fill="#1F2A25" fill-opacity="0.7">{{ $chart['pusat'] ?? 'Total' }}</text>
                <text x="21" y="25" text-anchor="middle" font-size="4" font-weight="700" fill="#1F2A25">{{ $pusatNilai }}</text>
            </svg>

            <ul class="w-full min-w-0 space-y-2 text-sm">
                @foreach ($segmen as $i => $s)
                    <li class="flex items-center gap-2">
                        <span class="inline-block size-3 shrink-0" style="background: {{ $s[3] ?? $palet[$i % count($palet)] }}"></span>
                        <span class="min-w-0 flex-1 truncate">{{ $s[0] }}</span>
                        <span class="tabular-nums shrink-0">{{ $format($s[1], $s[2]) }}</span>
                        <span class="tabular-nums shrink-0 w-14 text-right text-tinta/70">{{ number_format($s[1] / $total * 100, 1, ',', '.') }}%</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</figure>
