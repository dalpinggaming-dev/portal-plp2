@extends('layouts.app')
@section('title', 'Detail Peserta')
@section('content')
@if($akun = session('akun'))
<div class="alert alert-info">
  <b>Akun login untuk {{ $akun['nama'] }}</b> — catat dan sampaikan kepada peserta. Kata sandi ini hanya ditampilkan sekali.
  <div class="mt-2 p-2 bg-white rounded border" id="infoAkun">Alamat: {{ route('login') }}
Email: {{ $akun['email'] }}
Kata sandi awal: {{ $akun['sandi'] }}</div>
  <button type="button" class="btn btn-sm btn-outline-primary mt-2" onclick="navigator.clipboard.writeText(document.getElementById('infoAkun').innerText).then(()=>this.innerText='Tersalin')"><i class="bi bi-clipboard"></i> Salin</button>
</div>
<style>#infoAkun{white-space:pre-line;font-family:monospace}</style>
@endif

<div class="row g-4">
  <div class="col-xl-5">
    <div class="card p-4 mb-4">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <h2 class="h5 fw-bold mb-0">{{ $peserta->nama }}</h2>
        <span class="badge badge-{{ $peserta->status }}">{{ $peserta->statusLabel() }}</span>
      </div>
      <dl class="row small mb-3">
        <dt class="col-5">NIM</dt><dd class="col-7">{{ $peserta->nim }}</dd>
        <dt class="col-5">Email</dt><dd class="col-7">{{ $peserta->email }}</dd>
        <dt class="col-5">Nomor HP</dt><dd class="col-7">{{ $peserta->no_hp ?? '—' }}</dd>
        <dt class="col-5">Program studi</dt><dd class="col-7">{{ $peserta->prodi ?? '—' }}</dd>
        <dt class="col-5">Semester</dt><dd class="col-7">{{ $peserta->semester ?? '—' }}</dd>
        <dt class="col-5">Sumber data</dt><dd class="col-7">{{ ['csv' => 'Impor CSV', 'excel' => 'Impor Excel'][$peserta->sumber] ?? 'Google Form' }}</dd>
        <dt class="col-5">Login terakhir</dt><dd class="col-7">{{ $peserta->user?->last_login_at?->format('d/m/Y H:i') ?? 'Belum pernah' }}</dd>
        @if($peserta->catatan)<dt class="col-5">Catatan</dt><dd class="col-7">{{ $peserta->catatan }}</dd>@endif
      </dl>
      <div class="d-flex flex-wrap gap-2">
        @if($peserta->status !== 'terverifikasi')
          <form method="POST" action="{{ route('admin.peserta.verifikasi', $peserta) }}" onsubmit="return confirm('Verifikasi peserta dan buat akun login?')">@csrf<button class="btn btn-success"><i class="bi bi-patch-check"></i> Verifikasi &amp; Buat Akun</button></form>
        @else
          <form method="POST" action="{{ route('admin.peserta.reset', $peserta) }}" onsubmit="return confirm('Reset kata sandi peserta?')">@csrf<button class="btn btn-outline-primary"><i class="bi bi-key"></i> Reset Kata Sandi</button></form>
        @endif
        @if($peserta->status !== 'ditolak')
          <button class="btn btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#formTolak">Tolak</button>
        @endif
      </div>
      <form class="collapse mt-3" id="formTolak" method="POST" action="{{ route('admin.peserta.tolak', $peserta) }}">
        @csrf
        <textarea class="form-control mb-2" name="catatan" rows="2" placeholder="Alasan penolakan" required></textarea>
        <button class="btn btn-danger btn-sm">Simpan Penolakan</button>
      </form>
    </div>

    <div class="card p-4 mb-4">
      <h2 class="h5 fw-bold">Penempatan</h2>
      <form method="POST" action="{{ route('admin.peserta.penempatan', $peserta) }}">
        @csrf @method('PUT')
        <label class="form-label small" for="sekolah_mitra_id">Sekolah mitra</label>
        <select class="form-select mb-2" id="sekolah_mitra_id" name="sekolah_mitra_id">
          <option value="">— Belum ditempatkan —</option>
          @foreach($sekolah as $s)<option value="{{ $s->id }}" @selected($peserta->sekolah_mitra_id == $s->id)>{{ $s->nama }}</option>@endforeach
        </select>
        <label class="form-label small" for="dpl_id">Dosen Pembimbing Lapangan</label>
        <select class="form-select mb-2" id="dpl_id" name="dpl_id">
          <option value="">— Pilih —</option>
          @foreach($dpl as $d)<option value="{{ $d->id }}" @selected($peserta->dpl_id == $d->id)>{{ $d->nama }}</option>@endforeach
        </select>
        <label class="form-label small" for="guru_pamong_id">Guru Pamong</label>
        <select class="form-select mb-3" id="guru_pamong_id" name="guru_pamong_id">
          <option value="">— Pilih —</option>
          @foreach($pamong as $g)<option value="{{ $g->id }}" @selected($peserta->guru_pamong_id == $g->id)>{{ $g->nama }}{{ $g->sekolahMitra ? ' — '.$g->sekolahMitra->nama : '' }}</option>@endforeach
        </select>
        <button class="btn btn-primary">Simpan Penempatan</button>
      </form>
    </div>
  </div>

  <div class="col-xl-7">
    <div class="card p-4 mb-4">
      <h2 class="h5 fw-bold">Sertifikat PLP-II</h2>
      @if($c = $peserta->sertifikat)
        <p class="mb-2">Nomor <b>{{ $c->nomor }}</b>, terbit {{ $c->tanggal_terbit->format('d/m/Y') }}.
        @if($c->path)<a href="{{ route('admin.sertifikat.unduh', $c) }}">Unduh PDF</a>@endif</p>
      @endif
      <form method="POST" action="{{ route('admin.sertifikat.store', $peserta) }}" enctype="multipart/form-data" class="row g-2">
        @csrf
        <div class="col-md-6"><input class="form-control" name="nomor" value="{{ old('nomor', $peserta->sertifikat->nomor ?? '') }}" placeholder="Nomor, mis. 001/UN44.C3/LL/2026" required></div>
        <div class="col-md-6"><input class="form-control" type="date" name="tanggal_terbit" value="{{ old('tanggal_terbit', optional($peserta->sertifikat?->tanggal_terbit)->format('Y-m-d')) }}" required aria-label="Tanggal terbit"></div>
        <div class="col-md-6"><input class="form-control" type="url" name="url_verifikasi" value="{{ old('url_verifikasi', $peserta->sertifikat->url_verifikasi ?? '') }}" placeholder="URL verifikasi SIM-PLP (opsional)"></div>
        <div class="col-md-6"><input class="form-control" type="file" name="file" accept=".pdf" aria-label="File sertifikat PDF"></div>
        <div class="col-12 d-flex gap-2">
          <button class="btn btn-primary" @disabled($peserta->status !== 'terverifikasi')>{{ $peserta->sertifikat ? 'Perbarui' : 'Terbitkan' }} Sertifikat</button>
        </div>
      </form>
      @if($c)
        <form method="POST" action="{{ route('admin.sertifikat.destroy', $c) }}" onsubmit="return confirm('Hapus sertifikat?')" class="mt-2">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0">Hapus sertifikat</button></form>
      @endif
    </div>

    <div class="card p-4 mb-4">
      <h2 class="h5 fw-bold">Berkas Peserta</h2>
      @include('admin.berkas._tabel', ['daftar' => $peserta->berkas, 'tampilPeserta' => false])
    </div>

    <form method="POST" action="{{ route('admin.peserta.destroy', $peserta) }}" onsubmit="return confirm('Hapus permanen data peserta, akun, dan seluruh berkasnya? Tindakan ini tidak dapat dibatalkan.')">
      @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Hapus Data Peserta</button>
    </form>
  </div>
</div>
@endsection
