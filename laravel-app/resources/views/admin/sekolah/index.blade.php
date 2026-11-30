@extends('layouts.app')
@section('title', 'Sekolah Mitra')
@section('content')
<div class="card p-4 mb-4">
  <h2 class="h6 fw-bold">Tambah Sekolah Mitra</h2>
  <form method="POST" action="{{ route('admin.sekolah.store') }}" class="row g-2">
    @csrf
    <div class="col-md-4"><input class="form-control" name="nama" placeholder="Nama sekolah" required></div>
    <div class="col-md-2"><input class="form-control" name="wilayah" placeholder="Kabupaten/kota"></div>
    <div class="col-md-3"><input class="form-control" name="alamat" placeholder="Alamat"></div>
    <div class="col-md-1"><input class="form-control" type="number" min="0" name="kuota" value="0" aria-label="Kuota" title="Kuota (0 = tanpa batas)"></div>
    <div class="col-md-auto"><button class="btn btn-primary w-100 text-nowrap"><i class="bi bi-plus-lg"></i> Tambah</button></div>
  </form>
</div>
<div class="card p-3">
  <div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Nama</th><th>Wilayah</th><th>Alamat</th><th>Kuota</th><th>Terisi</th><th></th></tr></thead>
    <tbody>
    @forelse($daftar as $s)
      <tr>
        <td><input form="f{{ $s->id }}" class="form-control form-control-sm" name="nama" value="{{ $s->nama }}" required></td>
        <td><input form="f{{ $s->id }}" class="form-control form-control-sm" name="wilayah" value="{{ $s->wilayah }}"></td>
        <td><input form="f{{ $s->id }}" class="form-control form-control-sm" name="alamat" value="{{ $s->alamat }}"></td>
        <td style="width:90px"><input form="f{{ $s->id }}" class="form-control form-control-sm" type="number" min="0" name="kuota" value="{{ $s->kuota }}"></td>
        <td>{{ $s->pesertas_count }}</td>
        <td class="text-nowrap">
          <form method="POST" action="{{ route('admin.sekolah.update', $s) }}" id="f{{ $s->id }}">@csrf @method('PUT')</form>
          <button form="f{{ $s->id }}" class="btn btn-sm btn-primary">Simpan</button>
          <form class="d-inline" method="POST" action="{{ route('admin.sekolah.destroy', $s) }}" onsubmit="return confirm('Hapus sekolah ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
        </td>
      </tr>
    @empty
      <tr><td colspan="6" class="text-secondary">Belum ada sekolah mitra.</td></tr>
    @endforelse
    </tbody></table></div>
  <div class="form-text">Kuota 0 berarti tanpa batas.</div>
</div>
@endsection
