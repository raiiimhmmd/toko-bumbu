@extends('layouts.app')
@section('title', 'Pengguna')
@section('actions')
    <a href="{{ route('pengguna.create') }}" class="btn btn-primary">Tambah akun kasir</a>
@endsection

@section('content')
<div class="panel overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>Nama</th><th>Nama pengguna</th><th>Peran</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @foreach ($users as $u)
            <tr>
                <td class="font-semibold">{{ $u->name }}</td>
                <td>{{ $u->username }}</td>
                <td>{{ $u->isAdmin() ? 'Admin' : 'Kasir' }}</td>
                <td>@if ($u->is_active)<span class="badge badge-ok">Aktif</span>@else<span class="badge badge-bad">Nonaktif</span>@endif</td>
                <td class="text-right"><a href="{{ route('pengguna.edit', $u) }}" class="btn btn-sm">Ubah</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
