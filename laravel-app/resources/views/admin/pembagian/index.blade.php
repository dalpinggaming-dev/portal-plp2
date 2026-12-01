@extends('layouts.app')
@section('title', 'Pembagian Lokasi PLP-II')
@section('content')
@if($tanpaJenjang || $tanpaDpl)
  <div class="alert alert-warning small mb-3">
    @if($tanpaJenjang)<div><i class="bi bi-exclamation-triangle"></i> {{ $tanpaJenjang }} sekolah belum diisi <b>jenjang</b> sehingga tidak ikut pembagian.</div>@endif
    @if($tanpaDpl)<div><i class="bi bi-exclamation-triangle"></i> {{ $tanpaDpl }} sekolah belum memiliki <b>2 DPL</b>.</div>@endif
    <a href="{{ route('admin.sekolah.index') }}">Lengkapi di menu Sekolah Mitra →</a>
  </div>
@endif

@if(! $rancangan)
<div class="row g-3 mb-4">
  <div class="col-md-4"><div class="card stat p-3 h-100"><div class="num">{{ $belum }}</div><div class="small text-secondary">Peserta terverifikasi belum ditempatkan</div></div></div>
  <div class="col-md-4"><div class="card stat p-3 h-100"><div class="num">{{ $sudah }}</div><div class="small text-secondary">Peserta sudah ditempatkan</div></div></div>
  <div class="col-md-4"><div class="card stat p-3 h-100"><div class="num">{{ $sekolah->whereNotNull('jenjang')->count() }}</div><div class="small text-secondary">Sekolah siap dibagi (berjenjang)</div></div></div>
</div>
<div class="card p-4 mb-4">
  <h2 class="h5 fw-bold">Buat Rancangan Pembagian</h2>
  <p class="text-secondary small mb-3">Peserta terverifikasi dibagi <b>rata</b> ke sekolah yang jenjangnya sesuai prodi (PGSD → SD, PG-PAUD → TK, prodi lain → SMP/SMA/SMK), dengan memperhatikan kuota sekolah. Hasilnya berupa <b>rancangan</b> yang bisa diperiksa dan diubah sebelum disimpan.</p>
  <form method="POST" action="{{ route('admin.pembagian.rancang') }}" class="d-flex flex-wrap gap-3 align-items-end">
    @csrf
    <div>
      <div class="form-check"><input class="form-check-input" type="radio" name="mode" value="belum" id="mBelum" checked><label class="form-check-label" for="mBelum">Hanya peserta yang <b>belum ditempatkan</b> ({{ $belum }})</label></div>
      <div class="form-check"><input class="form-check-input" type="radio" name="mode" value="semua" id="mSemua"><label class="form-check-label" for="mSemua">Bagi ulang <b>semua</b> peserta terverifikasi ({{ $belum + $sudah }})</label></div>
    </div>
    <button class="btn btn-primary"><i class="bi bi-shuffle"></i> Buat Rancangan</button>
  </form>
</div>
@else
<form method="POST" action="{{ route('admin.pembagian.simpan') }}">
  @csrf
  <div class="card p-3 mb-3 d-flex flex-row flex-wrap align-items-center gap-2 sticky-top" style="top:8px;z-index:5">
    <div class="flex-grow-1"><b>Rancangan</b> untuk {{ $rancangan['total'] }} peserta ({{ $rancangan['mode'] === 'semua' ? 'bagi ulang semua' : 'yang belum ditempatkan' }}). Ubah sekolah per peserta bila perlu.</div>
    <button class="btn btn-success" onclick="return confirm('Simpan pembagian lokasi ini?')"><i class="bi bi-check2-circle"></i> Simpan Pembagian</button>
    <button form="formBatal" class="btn btn-outline-secondary">Batal</button>
  </div>

  @if($rancangan['gagal']->isNotEmpty())
    <div class="alert alert-warning">
      <b>{{ $rancangan['gagal']->count() }} peserta tidak dapat dibagi otomatis:</b>
      <ul class="mb-0 small">@foreach($rancangan['gagal'] as $g)<li>{{ $g['peserta']->nama }} ({{ $g['peserta']->prodi ?? 'prodi kosong' }}): {{ $g['alasan'] }}</li>@endforeach</ul>
    </div>
  @endif

  <div class="row g-3">
  @foreach($sekolah->whereNotNull('jenjang') as $s)
    @php $anggota = $rancangan['grup'][$s->id] ?? []; @endphp
    <div class="col-xl-6">
      <div class="card p-3 h-100">
        <div class="d-flex justify-content-between align-items-start">
          <div>
            <h3 class="h6 fw-bold mb-0">{{ $s->nama }} <span class="badge text-bg-primary">{{ $s->jenjang }}</span></h3>
            <div class="small text-secondary">DPL: {{ $s->dpls->pluck('nama')->join(' & ') ?: 'belum ditetapkan' }}</div>
          </div>
          <span class="badge rounded-pill text-bg-light border fs-6">{{ count($anggota) }}{{ $rancangan['mode'] === 'belum' && $s->pesertas_count ? ' + '.$s->pesertas_count.' lama' : '' }}{{ $s->kuota ? ' / '.$s->kuota : '' }}</span>
        </div>
        <table class="table table-sm align-middle mt-2 mb-0">
          <tbody>
          @forelse($anggota as $p)
            <tr>
              <td class="small">{{ $p->nama }}<div class="text-secondary">{{ $p->nim }} · {{ $p->prodi }}</div></td>
              <td style="width:45%">
                <select class="form-select form-select-sm" name="tempat[{{ $p->id }}]" aria-label="Sekolah untuk {{ $p->nama }}">
                  @foreach($sekolah->whereNotNull('jenjang') as $o)
                    <option value="{{ $o->id }}" @selected($o->id === $s->id)>{{ $o->jenjang }} · {{ $o->nama }}</option>
                  @endforeach
                </select>
              </td>
            </tr>
          @empty
            <tr><td class="small text-secondary">Tidak ada peserta baru di sekolah ini.</td></tr>
          @endforelse
          </tbody>
        </table>
      </div>
    </div>
  @endforeach
  </div>
</form>
<form id="formBatal" method="POST" action="{{ route('admin.pembagian.batal') }}">@csrf</form>
@endif

@if(! $rancangan)
<div class="card p-3">
  <h2 class="h6 fw-bold">Keadaan Saat Ini</h2>
  <div class="table-responsive"><table class="table table-sm align-middle mb-0">
    <thead><tr><th>Sekolah</th><th>Jenjang</th><th>DPL</th><th>Peserta</th><th>Kuota</th></tr></thead>
    <tbody>
    @forelse($sekolah as $s)
      <tr><td>{{ $s->nama }}</td><td>{{ $s->jenjang ?? '—' }}</td><td class="small">{{ $s->dpls->pluck('nama')->join(' & ') ?: '—' }}</td><td>{{ $s->pesertas_count }}</td><td>{{ $s->kuota ?: '∞' }}</td></tr>
    @empty
      <tr><td colspan="5" class="text-secondary">Belum ada sekolah mitra.</td></tr>
    @endforelse
    </tbody></table></div>
</div>
@endif
@endsection
