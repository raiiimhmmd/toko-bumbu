{{-- Logo + nama toko. Pakai: @include('partials.logo', ['ukuran' => 'kecil'])  atau  'besar' (login). 'blend' => true menyamarkan latar putih logo --}}
@php
    $logo = logo_url();
    $besar = ($ukuran ?? 'kecil') === 'besar';
    $blend = (bool) ($blend ?? false);
    $sudahAdaNama = (bool) config('toko.logo_sudah_ada_nama');
    // Logo yang sudah memuat tulisan nama perlu lebih tinggi agar tulisannya terbaca.
    $tinggi = $sudahAdaNama ? ($besar ? 'h-24' : 'h-14') : ($besar ? 'h-16' : 'h-9');
@endphp
@if ($logo)
    <img src="{{ $logo }}" alt="{{ $sudahAdaNama ? nama_toko() : '' }}" class="{{ $tinggi }} w-auto max-w-full object-contain shrink-0 {{ $blend ? 'mix-blend-multiply' : '' }}">
    @unless ($sudahAdaNama)
        <span class="font-judul font-bold {{ $besar ? 'text-3xl' : 'text-xl' }} text-pandan truncate">{{ nama_toko() }}</span>
    @endunless
@else
    <span class="font-judul font-bold {{ $besar ? 'text-4xl' : 'text-xl' }} text-pandan truncate">{{ nama_toko() }}</span>
@endif
