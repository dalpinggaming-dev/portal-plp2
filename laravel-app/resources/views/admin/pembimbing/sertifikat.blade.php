@extends('layouts.app')
@section('title', 'Sertifikat DPL & Guru Pamong')
@section('content')
<div class="card p-4 mb-4">
  <h2 class="h6 fw-bold mb-1">Terbitkan Sekaligus</h2>
  <p class="small text-secondary mb-3">Satu nomor dan tanggal untuk semua pembimbing yang dipilih (sesuai ketentuan nomor sertifikat yang sama untuk satu penerbitan). File PDF dan link verifikasi SIM-PLP dapat dilengkapi per orang di tabel bawah.</p>
  <form method="POST" action="{{ route('admin.sertifikat-pembimbing.massal') }}" class="row g-2 align-items-end" onsubmit="return confirm('Terbitkan sertifikat untuk pembimbing yang dipilih?')">
    @csrf
    <div class="col-md-4"><label class="form-label small mb-0">Nomor sertifikat</label><input class="form-control" name="nomor" value="{{ old('nomor') }}" placeholder="001/UN44.C3/LL/2026" required></div>
    <div class="col-md-2"><label class="form-label small mb-0">Tanggal terbit</label><input class="form-control" type="date" name="tanggal_terbit" value="{{ old('tanggal_terbit', now()->format('Y-m-d')) }}" required></div>
    <div class="col-md-2"><label class="form-label small mb-0">Untuk</label>
      <select class="form-select" name="untuk"><option value="semua">Semua pembimbing</option><option value="dpl">DPL saja</option><option value="guru_pamong">Guru Pamong saja</option></select></div>
    <div class="col-md-2"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="timpa" value="1" id="timpa"><label class="form-check-label small" for="timpa">Timpa yang sudah ada</label></div></div>
    <div class="col-md-2"><button class="btn btn-primary w-100 text-nowrap"><i class="bi bi-award"></i> Terbitkan</button></div>
  </form>
</div>

<div class="card p-3">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <div class="small text-secondary">{{ $jumlahTerbit }} dari {{ $daftar->count() }} pembimbing sudah memiliki sertifikat.</div>
    <div class="btn-group btn-group-sm">
      <a class="btn btn-outline-primary {{ ! request('peran') ? 'active' : '' }}" href="{{ route('admin.sertifikat-pembimbing.index') }}">Semua</a>
      <a class="btn btn-outline-primary {{ request('peran') === 'dpl' ? 'active' : '' }}" href="{{ route('admin.sertifikat-pembimbing.index', ['peran' => 'dpl']) }}">DPL</a>
      <a class="btn btn-outline-primary {{ request('peran') === 'guru_pamong' ? 'active' : '' }}" href="{{ route('admin.sertifikat-pembimbing.index', ['peran' => 'guru_pamong']) }}">Guru Pamong</a>
    </div>
  </div>
  <div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Nama</th><th>Peran</th><th>Sekolah</th><th>Nomor</th><th>Tanggal</th><th>File / Verifikasi</th><th></th></tr></thead>
    <tbody>
    @forelse($daftar as $p)
      @php $s = $p->sertifikat; @endphp
      <tr>
        <td class="fw-semibold">{{ $p->nama }}<div class="small text-secondary fw-normal">{{ $p->nip }}</div></td>
        <td class="small">{{ \App\Models\Pembimbing::PERAN[$p->peran] }}</td>
        <td class="small">{{ $p->sekolahMitra->nama ?? '—' }}</td>
        <td class="small">{{ $s->nomor ?? '—' }}</td>
        <td class="small text-nowrap">{{ $s?->tanggal_terbit?->format('d/m/Y') ?? '—' }}</td>
        <td class="text-nowrap">
          @if($s?->path)<a class="btn btn-sm btn-outline-primary" href="{{ route('admin.sertifikat-pembimbing.unduh', $s) }}" title="Unduh PDF"><i class="bi bi-file-earmark-pdf"></i> PDF</a>@elseif($s)<span class="badge text-bg-warning">PDF belum diunggah</span>@endif
          @if($s?->url_verifikasi)<a class="btn btn-sm btn-outline-secondary" href="{{ $s->url_verifikasi }}" target="_blank" rel="noopener" title="Verifikasi SIM-PLP"><i class="bi bi-qr-code"></i></a>@endif
          @if(! $s)<span class="badge text-bg-light border">Belum terbit</span>@endif
        </td>
        <td class="text-nowrap">
          <button class="btn btn-sm btn-primary" data-bs-toggle="collapse" data-bs-target="#s{{ $p->id }}">{{ $s ? 'Ubah' : 'Terbitkan' }}</button>
          @if($s)
            <form class="d-inline" method="POST" action="{{ route('admin.sertifikat-pembimbing.destroy', $s) }}" onsubmit="return confirm('Hapus sertifikat {{ addslashes($p->nama) }}?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button></form>
          @endif
        </td>
      </tr>
      <tr class="collapse" id="s{{ $p->id }}">
        <td colspan="7" class="bg-light">
          <form method="POST" action="{{ route('admin.sertifikat-pembimbing.store', $p) }}" enctype="multipart/form-data" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-3"><label class="form-label small mb-0">Nomor</label><input class="form-control form-control-sm" name="nomor" value="{{ $s->nomor ?? '' }}" placeholder="001/UN44.C3/LL/2026" required></div>
            <div class="col-md-2"><label class="form-label small mb-0">Tanggal terbit</label><input class="form-control form-control-sm" type="date" name="tanggal_terbit" value="{{ $s?->tanggal_terbit?->format('Y-m-d') ?? now()->format('Y-m-d') }}" required></div>
            <div class="col-md-3"><label class="form-label small mb-0">Link verifikasi SIM-PLP (opsional)</label><input class="form-control form-control-sm" type="url" name="url_verifikasi" value="{{ $s->url_verifikasi ?? '' }}"></div>
            <div class="col-md-3"><label class="form-label small mb-0">File PDF {{ $s?->path ? '(ganti)' : '' }}</label><input class="form-control form-control-sm" type="file" name="file" accept=".pdf"></div>
            <div class="col-md-1"><button class="btn btn-sm btn-primary w-100">Simpan</button></div>
          </form>
        </td>
      </tr>
    @empty
      <tr><td colspan="7" class="text-secondary">Belum ada data pembimbing. Tambahkan di menu <a href="{{ route('admin.pembimbing.index') }}">DPL &amp; Guru Pamong</a>.</td></tr>
    @endforelse
    </tbody></table></div>
</div>
@endsection
