@extends('layouts.app')
@section('title', 'Sertifikat PLP-II')
@section('content')
<div class="card p-4" style="max-width:640px">
@if($s = $peserta->sertifikat)
  <div class="text-center mb-3"><i class="bi bi-award" style="font-size:3.5rem;color:#d6246e"></i></div>
  <dl class="row">
    <dt class="col-sm-4">Nomor sertifikat</dt><dd class="col-sm-8">{{ $s->nomor }}</dd>
    <dt class="col-sm-4">Tanggal terbit</dt><dd class="col-sm-8">{{ $s->tanggal_terbit->translatedFormat('d F Y') }}</dd>
  </dl>
  <div class="d-flex flex-wrap gap-2">
    @if($s->path)<a class="btn btn-primary" href="{{ route('peserta.sertifikat.unduh') }}"><i class="bi bi-download"></i> Unduh Sertifikat (PDF)</a>@endif
    @if($s->url_verifikasi)<a class="btn btn-outline-primary" href="{{ $s->url_verifikasi }}" target="_blank" rel="noopener"><i class="bi bi-qr-code"></i> Halaman Verifikasi</a>@endif
  </div>
@else
  <p class="mb-0 text-secondary">Sertifikat PLP-II belum diterbitkan. Sertifikat akan muncul di halaman ini setelah kegiatan selesai dan penilaian diproses oleh UPT PPL.</p>
@endif
</div>
@endsection
