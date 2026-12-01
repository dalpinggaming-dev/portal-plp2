@extends('layouts.app')
@section('title', 'Status & Penempatan')
@section('content')
<div class="card p-4 mb-4">
  <div class="d-flex flex-wrap align-items-center gap-3">
    <div class="flex-grow-1">
      <div class="text-secondary small">Selamat datang,</div>
      <div class="h4 fw-bold mb-0">{{ $peserta->nama }}</div>
      <div class="text-secondary">NIM {{ $peserta->nim }} · {{ $peserta->prodi ?? '—' }}</div>
    </div>
    <span class="badge rounded-pill fs-6 px-3 py-2 badge-{{ $peserta->status }}">{{ $peserta->statusLabel() }}</span>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card p-4 h-100">
      <h2 class="h5 fw-bold mb-3"><i class="bi bi-geo-alt text-danger"></i> Penempatan PLP-II</h2>
      @if($peserta->sekolahMitra)
        <dl class="row mb-0">
          <dt class="col-sm-4">Sekolah mitra</dt><dd class="col-sm-8">{{ $peserta->sekolahMitra->nama }}<br><span class="text-secondary small">{{ $peserta->sekolahMitra->alamat }} {{ $peserta->sekolahMitra->wilayah }}</span></dd>
          <dt class="col-sm-4">Dosen Pembimbing Lapangan</dt><dd class="col-sm-8">
            @forelse($peserta->sekolahMitra->dpls as $d)
              <div>{{ $d->nama }}@if($d->no_hp) <span class="small text-secondary">· HP {{ $d->no_hp }}</span>@endif</div>
            @empty
              Belum ditetapkan
            @endforelse
          </dd>
          <dt class="col-sm-4">Guru Pamong</dt><dd class="col-sm-8">{{ $peserta->guruPamong->nama ?? 'Belum ditetapkan' }}@if($peserta->guruPamong?->no_hp)<br><span class="small text-secondary">HP {{ $peserta->guruPamong->no_hp }}</span>@endif</dd>
        </dl>
      @else
        <p class="text-secondary mb-0">Penempatan sekolah mitra belum ditetapkan. Pantau halaman ini dan pengumuman di portal PLP-II.</p>
      @endif
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card p-4 h-100">
      <h2 class="h5 fw-bold mb-3"><i class="bi bi-folder2-open text-danger"></i> Rekap Berkas</h2>
      @foreach(\App\Models\Berkas::STATUS as $k => $label)
        <div class="d-flex justify-content-between border-bottom py-2"><span>{{ $label }}</span><b>{{ $rekap[$k] ?? 0 }}</b></div>
      @endforeach
      <a href="{{ route('peserta.berkas') }}" class="btn btn-primary mt-3">Unggah Berkas / Logbook</a>
      <hr>
      <div class="d-flex justify-content-between align-items-center">
        <span><i class="bi bi-award text-danger"></i> Sertifikat</span>
        @if($peserta->sertifikat)<a href="{{ route('peserta.sertifikat') }}" class="btn btn-sm btn-outline-primary">Tersedia</a>@else<span class="text-secondary small">Belum terbit</span>@endif
      </div>
    </div>
  </div>
</div>
@endsection
