@extends('layouts.app')
@section('title', 'DPL & Guru Pamong')
@section('content')
<div class="mb-3"><a class="btn btn-outline-primary" href="{{ route('admin.sertifikat-pembimbing.index') }}"><i class="bi bi-award"></i> Sertifikat DPL &amp; Guru Pamong</a></div>
<div class="card p-4 mb-4">
  <h2 class="h6 fw-bold">Tambah Pembimbing</h2>
  <form method="POST" action="{{ route('admin.pembimbing.store') }}" class="row g-2">
    @csrf
    <div class="col-md-3"><input class="form-control" name="nama" placeholder="Nama lengkap dan gelar" required></div>
    <div class="col-md-2"><input class="form-control" name="nip" placeholder="NIP/NIDN"></div>
    <div class="col-md-2"><select class="form-select" name="peran" required aria-label="Peran">@foreach(\App\Models\Pembimbing::PERAN as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
    <div class="col-md-2"><select class="form-select" name="sekolah_mitra_id" aria-label="Sekolah"><option value="">Sekolah (Guru Pamong)</option>@foreach($sekolah as $s)<option value="{{ $s->id }}">{{ $s->nama }}</option>@endforeach</select></div>
    <div class="col-md-1"><input class="form-control" name="no_hp" placeholder="No. HP"></div>
    <div class="col-md-auto"><button class="btn btn-primary w-100 text-nowrap"><i class="bi bi-plus-lg"></i> Tambah</button></div>
  </form>
</div>
<div class="card p-3">
  <div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Nama</th><th>NIP/NIDN</th><th>Peran</th><th>Sekolah</th><th>HP</th><th></th></tr></thead>
    <tbody>
    @forelse($daftar as $p)
      <tr>
        <td><input form="p{{ $p->id }}" class="form-control form-control-sm" name="nama" value="{{ $p->nama }}" required></td>
        <td><input form="p{{ $p->id }}" class="form-control form-control-sm" name="nip" value="{{ $p->nip }}"></td>
        <td><select form="p{{ $p->id }}" class="form-select form-select-sm" name="peran">@foreach(\App\Models\Pembimbing::PERAN as $k => $v)<option value="{{ $k }}" @selected($p->peran === $k)>{{ $v }}</option>@endforeach</select></td>
        <td><select form="p{{ $p->id }}" class="form-select form-select-sm" name="sekolah_mitra_id"><option value="">—</option>@foreach($sekolah as $s)<option value="{{ $s->id }}" @selected($p->sekolah_mitra_id == $s->id)>{{ $s->nama }}</option>@endforeach</select></td>
        <td><input form="p{{ $p->id }}" class="form-control form-control-sm" name="no_hp" value="{{ $p->no_hp }}"></td>
        <td class="text-nowrap">
          <form method="POST" action="{{ route('admin.pembimbing.update', $p) }}" id="p{{ $p->id }}">@csrf @method('PUT')</form>
          <button form="p{{ $p->id }}" class="btn btn-sm btn-primary">Simpan</button>
          <form class="d-inline" method="POST" action="{{ route('admin.pembimbing.destroy', $p) }}" onsubmit="return confirm('Hapus pembimbing ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
        </td>
      </tr>
    @empty
      <tr><td colspan="6" class="text-secondary">Belum ada data pembimbing.</td></tr>
    @endforelse
    </tbody></table></div>
</div>
@endsection
