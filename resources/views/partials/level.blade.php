{{-- Indikator "level toples". Pakai: @include('partials.level', ['p' => $product]) --}}
@php $warna = $p->stock <= 0 ? 'bg-cabai' : ($p->stock <= $p->min_stock ? 'bg-kunyit' : 'bg-pandan'); @endphp
<div class="h-2 w-full bg-latar border border-garis" role="img" aria-label="Isi stok {{ $p->level_persen }} persen">
    <div class="h-full {{ $warna }}" style="width: {{ $p->level_persen }}%"></div>
</div>
