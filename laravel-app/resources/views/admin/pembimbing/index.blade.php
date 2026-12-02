@extends('layouts.app')
@section('title', 'DPL & Guru Pamong')
@section('content')
@if(session('gagal_impor'))
  <div class="alert alert-warning"><b>Catatan impor:</b><ul class="mb-0 small">@foreach(session('gagal_impor') as $g)<li>{{ $g }}</li>@endforeach</ul></div>
@endif
<div class="mb-3 d-flex flex-wrap gap-2">
  <a class="btn btn-outline-primary" href="{{ route('admin.sertifikat-pembimbing.index') }}"><i class="bi bi-award"></i> Sertifikat DPL &amp; Guru Pamong</a>
  <a class="btn btn-outline-success" href="{{ route('admin.pembimbing.ekspor', request()->only('peran')) }}"><i class="bi bi-file-earmark-excel"></i> Ekspor ke Excel</a>
  <a class="btn btn-success" href="{{ route('admin.rekap.biodata') }}"><i class="bi bi-file-earmark-spreadsheet"></i> Unduh Rekapan Biodata (Excel)</a>
</div>
<div class="card p-4 mb-4">
  <h2 class="h6 fw-bold mb-1">Impor dari Excel (banyak sekaligus)</h2>
  <p class="small text-secondary mb-2">Bisa langsung memakai <b>file rekapan UPT</b> (misalnya "REKAPAN DAFTAR PESERTA - DPL dan GP ..."): lembar <b>DPL</b> dan lembar <b>KEPSEK WAKASEK &amp; GP</b> dibaca otomatis, judul di baris atas dilewati, dan sel sekolah yang digabung untuk 2 DPL tetap dikenali. Atau pakai template (Nama | NIP/NIDN | Pangkat/Gol | NIK | NPWP | Peran | Sekolah | HP). Peran: <b>DPL, Kepala Sekolah, Wakasek Kurikulum, Guru Pamong</b>. Isi <b>Sekolah Mitra</b> terlebih dahulu agar nama sekolah cocok. Data dengan NIP sama diperbarui, bukan diduplikasi.</p>
  <form method="POST" action="{{ route('admin.pembimbing.impor') }}" enctype="multipart/form-data" class="d-flex flex-wrap gap-2">
    @csrf
    <a class="btn btn-outline-secondary" href="{{ route('admin.pembimbing.template') }}"><i class="bi bi-download"></i> Unduh Template Excel</a>
    <input class="form-control" style="max-width:360px" type="file" name="berkas_impor" accept=".xlsx,.csv" required aria-label="File Excel DPL dan Guru Pamong">
    <select class="form-select" style="max-width:260px" name="peran_bawaan" aria-label="Peran bawaan" title="Dipakai bila file tidak punya kolom Peran"><option value="">Peran bawaan: otomatis</option>@foreach(\App\Models\Pembimbing::PERAN as $k => $v)<option value="{{ $k }}">Bila tanpa kolom peran: {{ $v }}</option>@endforeach</select>
    <button class="btn btn-primary"><i class="bi bi-upload"></i> Impor</button>
  </form>
</div>
<div class="card p-4 mb-4">
  <h2 class="h6 fw-bold">Tambah Pembimbing</h2>
  <form method="POST" action="{{ route('admin.pembimbing.store') }}" class="row g-2">
    @csrf
    <div class="col-md-3"><input class="form-control" name="nama" placeholder="Nama lengkap dan gelar" required></div>
    <div class="col-md-2"><input class="form-control" name="nip" placeholder="NIP/NIDN"></div>
    <div class="col-md-2"><select class="form-select" name="peran" required aria-label="Peran">@foreach(\App\Models\Pembimbing::PERAN as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
    <div class="col-md-2"><select class="form-select" name="sekolah_mitra_id" aria-label="Sekolah"><option value="">Sekolah (selain DPL)</option>@foreach($sekolah as $s)<option value="{{ $s->id }}">{{ $s->nama }}</option>@endforeach</select></div>
    <div class="col-md-1"><input class="form-control" name="no_hp" placeholder="No. HP"></div>
    <div class="col-md-auto"><button class="btn btn-primary w-100 text-nowrap"><i class="bi bi-plus-lg"></i> Tambah</button></div>
    <div class="col-md-3"><input class="form-control form-control-sm" name="pangkat_gol" placeholder="Pangkat/Gol (opsional)"></div>
    <div class="col-md-2"><input class="form-control form-control-sm" name="nik" placeholder="NIK (opsional)"></div>
    <div class="col-md-2"><input class="form-control form-control-sm" name="npwp" placeholder="NPWP (opsional)"></div>
  </form>
  <div class="form-text">DPL dipasang ke sekolah melalui menu Sekolah Mitra atau impor Excel. Kepala Sekolah, Wakasek, dan Guru Pamong dihubungkan ke sekolahnya melalui kolom Sekolah.</div>
</div>
<div class="card p-3">
  <form method="GET" class="d-flex flex-wrap gap-2 mb-2">
    <input class="form-control form-control-sm" style="max-width:240px" name="q" value="{{ request('q') }}" placeholder="Cari nama atau NIP/NIDN">
    <select class="form-select form-select-sm" style="max-width:220px" name="peran" onchange="this.form.submit()"><option value="">Semua peran</option>@foreach(\App\Models\Pembimbing::PERAN as $k => $v)<option value="{{ $k }}" @selected(request('peran') === $k)>{{ $v }}</option>@endforeach</select>
    <select class="form-select form-select-sm" style="max-width:260px" name="sekolah" onchange="this.form.submit()"><option value="">Semua sekolah</option>@foreach($sekolah as $sk)<option value="{{ $sk->id }}" @selected(request('sekolah') == $sk->id)>{{ $sk->nama }}</option>@endforeach</select>
    <button class="btn btn-sm btn-primary">Cari</button>
    @if(request()->hasAny(['q', 'peran', 'sekolah']))<a class="btn btn-sm btn-link" href="{{ route('admin.pembimbing.index') }}">Hapus filter</a>@endif
    <span class="small text-secondary ms-auto align-self-center">Ditemukan <b>{{ $daftar->count() }}</b> pembimbing</span>
  </form>
  <div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Nama</th><th>NIP/NIDN · NIK · NPWP</th><th>Pangkat/Gol</th><th>Peran</th><th>Sekolah</th><th>HP</th><th></th></tr></thead>
    <tbody>
    @forelse($daftar as $p)
      <tr>
        <td><input form="p{{ $p->id }}" class="form-control form-control-sm" name="nama" value="{{ $p->nama }}" required>
          @if($p->peran === 'dpl' && $p->sekolahDpl->isNotEmpty())<div class="small text-secondary mt-1">DPL di: {{ $p->sekolahDpl->pluck('nama')->join(', ') }}</div>@endif</td>
        <td style="min-width:170px"><input form="p{{ $p->id }}" class="form-control form-control-sm" name="nip" value="{{ $p->nip }}" placeholder="NIP/NIDN">
          <div class="d-flex gap-1 mt-1"><input form="p{{ $p->id }}" class="form-control form-control-sm" name="nik" value="{{ $p->nik }}" placeholder="NIK"><input form="p{{ $p->id }}" class="form-control form-control-sm" name="npwp" value="{{ $p->npwp }}" placeholder="NPWP"></div></td>
        <td style="min-width:150px"><input form="p{{ $p->id }}" class="form-control form-control-sm" name="pangkat_gol" value="{{ $p->pangkat_gol }}"></td>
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
      <tr><td colspan="7" class="text-secondary">Belum ada data pembimbing.</td></tr>
    @endforelse
    </tbody></table></div>
</div>
@endsection
