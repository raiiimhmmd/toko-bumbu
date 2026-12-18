@php $kelas = ['Habis' => 'badge-bad', 'Menipis' => 'badge-warn', 'Aman' => 'badge-ok'][$p->status_stok]; @endphp
<span class="badge {{ $kelas }}">{{ $p->status_stok }}</span>
