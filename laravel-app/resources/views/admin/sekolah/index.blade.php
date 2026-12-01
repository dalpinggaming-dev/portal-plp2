@extends('layouts.app')
@section('title', 'Sekolah Mitra')
@section('content')
@php
  $opsiDpl = function ($terpilih) use ($dpl) {
      $h = '<option value="">—</option>';
      foreach ($dpl as $d) {
          $h .= '<option value="'.$d->id.'"'.((int) $terpilih === $d->id ? ' selected' : '').'>'.e($d->nama).' ('.$d->sekolah_dpl_count.' sekolah)</option>';
      }
      return $h;
  };
@endphp
<div class="card p-4 mb-4">
  <h2 class="h6 fw-bold">Tambah Sekolah Mitra</h2>
  <form method="POST" action="{{ route('admin.sekolah.store') }}" class="row g-2 align-items-end">
    @csrf
    <div class="col-md-3"><label class="form-label small mb-0">Nama sekolah</label><input class="form-control" name="nama" value="{{ old('nama') }}" required></div>
    <div class="col-md-1"><label class="form-label small mb-0">Jenjang</label>
      <select class="form-select" name="jenjang" required><option value="">—</option>@foreach(\App\Models\SekolahMitra::JENJANG as $j)<option @selected(old('jenjang') === $j)>{{ $j }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label small mb-0">Kabupaten/kota</label><input class="form-control" name="wilayah" value="{{ old('wilayah') }}"></div>
    <div class="col-md-1"><label class="form-label small mb-0">Kuota</label><input class="form-control" type="number" min="0" name="kuota" value="{{ old('kuota', 0) }}"></div>
    <div class="col-md-2"><label class="form-label small mb-0">DPL 1</label><select class="form-select" name="dpl_1">{!! $opsiDpl(old('dpl_1')) !!}</select></div>
    <div class="col-md-2"><label class="form-label small mb-0">DPL 2</label><select class="form-select" name="dpl_2">{!! $opsiDpl(old('dpl_2')) !!}</select></div>
    <div class="col-md-1"><button class="btn btn-primary w-100 text-nowrap"><i class="bi bi-plus-lg"></i> Tambah</button></div>
    <div class="col-12"><input class="form-control form-control-sm" name="alamat" value="{{ old('alamat') }}" placeholder="Alamat sekolah (opsional)"></div>
  </form>
  <div class="form-text">Jenjang menentukan prodi yang dibagi ke sekolah ini: <b>SD</b> untuk PGSD, <b>TK</b> untuk PG-PAUD, <b>SMP/SMA/SMK</b> untuk prodi lainnya. Kuota 0 = tanpa batas. Data DPL diambil dari menu <a href="{{ route('admin.pembimbing.index') }}">DPL &amp; Guru Pamong</a>.</div>
</div>
<div class="card p-3">
  <div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Nama sekolah</th><th>Jenjang</th><th>Wilayah</th><th>Kuota</th><th>DPL 1</th><th>DPL 2</th><th>Terisi</th><th></th></tr></thead>
    <tbody>
    @forelse($daftar as $s)
      @php $d1 = $s->dpls->firstWhere('pivot.urutan', 1) ?? $s->dpls->get(0); $d2 = $s->dpls->firstWhere('pivot.urutan', 2) ?? $s->dpls->get(1); @endphp
      <tr class="{{ ! $s->jenjang ? 'table-warning' : '' }}">
        <td style="min-width:200px"><input form="f{{ $s->id }}" class="form-control form-control-sm" name="nama" value="{{ $s->nama }}" required>
          <input form="f{{ $s->id }}" class="form-control form-control-sm mt-1" name="alamat" value="{{ $s->alamat }}" placeholder="Alamat"></td>
        <td style="width:90px"><select form="f{{ $s->id }}" class="form-select form-select-sm" name="jenjang"><option value="">—</option>@foreach(\App\Models\SekolahMitra::JENJANG as $j)<option @selected($s->jenjang === $j)>{{ $j }}</option>@endforeach</select></td>
        <td style="min-width:120px"><input form="f{{ $s->id }}" class="form-control form-control-sm" name="wilayah" value="{{ $s->wilayah }}"></td>
        <td style="width:80px"><input form="f{{ $s->id }}" class="form-control form-control-sm" type="number" min="0" name="kuota" value="{{ $s->kuota }}"></td>
        <td style="min-width:170px"><select form="f{{ $s->id }}" class="form-select form-select-sm" name="dpl_1">{!! $opsiDpl($d1?->id) !!}</select></td>
        <td style="min-width:170px"><select form="f{{ $s->id }}" class="form-select form-select-sm" name="dpl_2">{!! $opsiDpl($d2?->id) !!}</select></td>
        <td>{{ $s->pesertas_count }}{{ $s->kuota ? '/'.$s->kuota : '' }}</td>
        <td class="text-nowrap">
          <form method="POST" action="{{ route('admin.sekolah.update', $s) }}" id="f{{ $s->id }}">@csrf @method('PUT')</form>
          <button form="f{{ $s->id }}" class="btn btn-sm btn-primary">Simpan</button>
          <form class="d-inline" method="POST" action="{{ route('admin.sekolah.destroy', $s) }}" onsubmit="return confirm('Hapus sekolah ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
        </td>
      </tr>
    @empty
      <tr><td colspan="8" class="text-secondary">Belum ada sekolah mitra.</td></tr>
    @endforelse
    </tbody></table></div>
  <div class="form-text">Baris kuning = jenjang belum diisi; sekolah tersebut tidak ikut pembagian otomatis.</div>
</div>
@endsection
