@extends('layouts.app')
@section('title', 'Dasbor Admin PLP-II')
@section('content')
<div class="row g-3 mb-4">
  @foreach([
    ['Total pendaftar', $total, 'bi-people', route('admin.peserta.index')],
    ['Menunggu verifikasi', $status['menunggu'] ?? 0, 'bi-hourglass-split', route('admin.peserta.index', ['status' => 'menunggu'])],
    ['Terverifikasi', $status['terverifikasi'] ?? 0, 'bi-patch-check', route('admin.peserta.index', ['status' => 'terverifikasi'])],
    ['Belum ditempatkan', $belumDitempatkan, 'bi-geo', route('admin.peserta.index', ['status' => 'terverifikasi'])],
    ['Berkas perlu diperiksa', $berkasBaru, 'bi-folder2-open', route('admin.berkas.index', ['status' => 'diunggah'])],
    ['Sertifikat terbit', $sertifikat, 'bi-award', route('admin.peserta.index', ['status' => 'terverifikasi'])],
  ] as [$label, $n, $ico, $url])
  <div class="col-6 col-xl-2">
    <a href="{{ $url }}" class="card stat p-3 h-100 text-decoration-none text-body">
      <div class="ico mb-2"><i class="bi {{ $ico }}"></i></div>
      <div class="num">{{ $n }}</div><div class="small text-secondary">{{ $label }}</div>
    </a>
  </div>
  @endforeach
</div>
<div class="row g-4">
  <div class="col-xl-7">
    <div class="card p-4">
      <h2 class="h5 fw-bold">Pendaftar Terbaru</h2>
      <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Nama</th><th>NIM</th><th>Prodi</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($terbaru as $p)
          <tr><td><a href="{{ route('admin.peserta.show', $p) }}">{{ $p->nama }}</a></td><td>{{ $p->nim }}</td><td>{{ $p->prodi }}</td>
          <td><span class="badge badge-{{ $p->status }}">{{ $p->statusLabel() }}</span></td></tr>
        @empty
          <tr><td colspan="4" class="text-secondary">Belum ada pendaftar. Data masuk otomatis dari Google Form atau impor CSV di menu Peserta.</td></tr>
        @endforelse
        </tbody></table></div>
    </div>
  </div>
  <div class="col-xl-5">
    <div class="card p-4">
      <h2 class="h5 fw-bold">Keterisian Sekolah Mitra</h2>
      @forelse($sekolah as $s)
        @php $pct = $s->kuota > 0 ? min(100, round($s->pesertas_count / $s->kuota * 100)) : 0; @endphp
        <div class="mb-3">
          <div class="d-flex justify-content-between small"><span>{{ $s->nama }}</span><b>{{ $s->pesertas_count }}/{{ $s->kuota ?: '∞' }}</b></div>
          <div class="progress" style="height:8px"><div class="progress-bar {{ $pct >= 100 ? 'bg-danger' : '' }}" style="width:{{ $pct }}%"></div></div>
        </div>
      @empty
        <p class="text-secondary mb-0">Belum ada sekolah mitra. <a href="{{ route('admin.sekolah.index') }}">Tambahkan</a>.</p>
      @endforelse
    </div>
  </div>
</div>
@endsection
