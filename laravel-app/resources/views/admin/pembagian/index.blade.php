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
<div class="d-flex flex-wrap gap-2 mb-3">
  <a class="btn btn-outline-primary" href="{{ route('admin.pembagian.cetak') }}" target="_blank"><i class="bi bi-printer"></i> Cetak Rekap Pembagian (PDF)</a>
  @foreach(\App\Http\Controllers\Admin\DokumenController::JENIS as $k => $v)
    <a class="btn btn-outline-secondary" href="{{ route('admin.dokumen.index', ['jenis' => $k]) }}" target="_blank"><i class="bi bi-file-earmark-text"></i> {{ $v }}</a>
  @endforeach
  <a class="btn btn-outline-secondary" href="{{ route('admin.foto.index') }}"><i class="bi bi-person-square"></i> Kelola Pas Foto</a>
</div>

<div class="row g-4">
  <div class="col-xl-7">
    <div class="card p-3">
      <h2 class="h5 fw-bold mb-1">Penempatan Manual</h2>
      <p class="small text-secondary">Centang mahasiswa, pilih sekolah tujuan, lalu klik <b>Tempatkan</b>. Nama tetap tampil beserta sekolahnya, sehingga tidak tertukar. Satu mahasiswa hanya bisa berada di <b>satu</b> sekolah; memilih sekolah lain berarti <b>memindahkan</b>.</p>
      <form method="GET" class="d-flex flex-wrap gap-2 mb-2">
        <div class="btn-group">
          @foreach(['belum' => 'Belum ditempatkan', 'sudah' => 'Sudah ditempatkan', 'semua' => 'Semua'] as $k => $v)
            <a class="btn btn-sm btn-outline-primary {{ $filter === $k ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['f' => $k]) }}">{{ $v }}</a>
          @endforeach
        </div>
        <input type="hidden" name="f" value="{{ $filter }}">
        <select class="form-select form-select-sm" style="max-width:220px" name="prodi" onchange="this.form.submit()">
          <option value="">Semua prodi</option>
          @foreach($daftarProdi as $pr)<option @selected(request('prodi') === $pr)>{{ $pr }}</option>@endforeach
        </select>
        <input class="form-control form-control-sm" style="max-width:200px" name="q" value="{{ request('q') }}" placeholder="Cari nama/NPM">
        <button class="btn btn-sm btn-outline-secondary">Cari</button>
      </form>

      <form method="POST" action="{{ route('admin.pembagian.tempatkan') }}" id="formTempat">
        @csrf
        <div class="d-flex flex-wrap align-items-center gap-2 p-2 mb-2 rounded bg-light sticky-top" style="top:8px;z-index:4">
          <span class="small"><b id="jml">0</b> dipilih</span>
          <select class="form-select form-select-sm" style="max-width:300px" name="sekolah_mitra_id" id="tujuan" required>
            <option value="">— Pilih sekolah tujuan —</option>
            @foreach($sekolah as $s)
              <option value="{{ $s->id }}" data-jenjang="{{ $s->jenjang }}" @selected(old('sekolah_mitra_id') == $s->id)>{{ $s->jenjang ?? '?' }} · {{ $s->nama }} ({{ $s->pesertas_count }}{{ $s->kuota ? '/'.$s->kuota : '' }})</option>
            @endforeach
          </select>
          <button class="btn btn-sm btn-primary" id="btnTempat" disabled><i class="bi bi-geo-alt"></i> Tempatkan</button>
          <div class="form-check small mb-0"><input class="form-check-input" type="checkbox" name="abaikan_jenjang" value="1" id="abaikan"><label class="form-check-label" for="abaikan">Abaikan kecocokan jenjang</label></div>
          <div class="small text-danger w-100 d-none" id="peringatan"></div>
        </div>
        <div class="table-responsive" style="max-height:560px;overflow:auto">
          <table class="table table-sm align-middle">
            <thead class="table-light" style="position:sticky;top:0"><tr><th><input class="form-check-input" type="checkbox" id="semua" aria-label="Pilih semua"></th><th>Nama</th><th>NPM</th><th>Prodi</th><th>Jenjang</th><th>Sekolah sekarang</th></tr></thead>
            <tbody>
            @forelse($daftar as $p)
              <tr>
                <td><input class="form-check-input pilih" type="checkbox" name="ids[]" value="{{ $p->id }}" data-sekolah="{{ $p->sekolahMitra->nama ?? '' }}" aria-label="Pilih {{ $p->nama }}"></td>
                <td class="small fw-semibold">{{ $p->nama }}</td>
                <td class="small">{{ $p->nim }}</td>
                <td class="small">{{ \App\Support\FormatPlp::prodi($p->prodi) }}</td>
                <td class="small">{{ implode('/', \App\Models\SekolahMitra::jenjangUntukProdi($p->prodi)) }}</td>
                <td>@if($p->sekolahMitra)<span class="badge text-bg-success">{{ $p->sekolahMitra->nama }}</span>@else<span class="badge text-bg-light border">Belum</span>@endif</td>
              </tr>
            @empty
              <tr><td colspan="6" class="small text-secondary">Tidak ada mahasiswa pada filter ini.</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
      </form>
    </div>
  </div>

  <div class="col-xl-5">
    <div class="card p-3">
      <h2 class="h5 fw-bold">Isi Setiap Sekolah</h2>
      @forelse($sekolah as $s)
        @php $isi = $anggota[$s->id] ?? collect(); $staf = $stafSekolah[$s->id] ?? collect(); @endphp
        <details class="border-bottom py-2" @if(old('sekolah_mitra_id') == $s->id || old('buka') == $s->id || old('sekolah_id') == $s->id) open @endif>
          <summary class="d-flex justify-content-between align-items-center" style="cursor:pointer">
            <span><b>{{ $s->nama }}</b> <span class="badge text-bg-primary">{{ $s->jenjang ?? '?' }}</span>
              <span class="d-block small text-secondary">DPL: {{ $s->dpls->pluck('nama')->join(' & ') ?: 'belum ditetapkan' }}</span></span>
            <span class="badge rounded-pill text-bg-light border">{{ $isi->count() }}{{ $s->kuota ? '/'.$s->kuota : '' }}</span>
          </summary>
          @if($isi->isNotEmpty())
          <form method="POST" action="{{ route('admin.pembagian.pamong') }}" class="mt-2 form-pamong">
            @csrf
            <input type="hidden" name="sekolah_id" value="{{ $s->id }}">
            <div class="d-flex flex-wrap gap-1 align-items-center mb-1">
              <select class="form-select form-select-sm" style="max-width:250px" name="pembimbing_id" aria-label="Guru Pamong untuk {{ $s->nama }}">
                <option value="">— Kosongkan Guru Pamong —</option>
                @foreach($staf as $g)<option value="{{ $g->id }}">{{ $g->nama }} ({{ \App\Models\Pembimbing::PERAN[$g->peran] }}, {{ $g->bimbingan_count }} mhs)</option>@endforeach
              </select>
              <button class="btn btn-sm btn-outline-primary">Pasang ke yang dicentang</button>
            </div>
            @if($staf->isEmpty())<div class="small text-warning">Belum ada Guru Pamong/Wakasek/Kepsek untuk sekolah ini (tambahkan di menu DPL &amp; Guru Pamong).</div>@endif
            <ul class="list-unstyled small mb-1">
              <li class="py-1 border-bottom"><label><input class="form-check-input me-1 pilih-sekolah" type="checkbox"> Pilih semua</label></li>
              @foreach($isi as $a)
                <li class="d-flex justify-content-between align-items-center py-1">
                  <label class="mb-0"><input class="form-check-input me-1 pilih-mhs" type="checkbox" name="ids[]" value="{{ $a->id }}">
                    {{ $a->nama }} <span class="text-secondary">· {{ \App\Support\FormatPlp::prodi($a->prodi) }}</span>
                    @if($a->guruPamong)<span class="badge text-bg-info">GP: {{ $a->guruPamong->nama }}</span>@else<span class="badge text-bg-light border">Belum ada GP</span>@endif
                  </label>
                  <button type="submit" form="kel{{ $a->id }}" class="btn btn-sm btn-link text-danger p-0">Keluarkan</button>
                </li>
              @endforeach
            </ul>
          </form>
          @foreach($isi as $a)
            <form id="kel{{ $a->id }}" method="POST" action="{{ route('admin.pembagian.keluarkan', $a) }}" onsubmit="return confirm('Keluarkan {{ addslashes($a->nama) }} dari {{ addslashes($s->nama) }}?')">@csrf</form>
          @endforeach
          @if($staf->isNotEmpty())
            <div class="small text-secondary mb-1">Pembimbing sekolah: {{ $staf->map(fn ($g) => $g->nama.' ('.$g->bimbingan_count.')')->join(', ') }}</div>
          @endif
          @else
            <p class="small text-secondary mt-2 mb-1">Belum ada mahasiswa.</p>
          @endif
          @if($isi->isNotEmpty())<a class="small" href="{{ route('admin.pembagian.cetak', ['sekolah' => $s->id]) }}" target="_blank"><i class="bi bi-printer"></i> Cetak sekolah ini</a>@endif
        </details>
      @empty
        <p class="text-secondary small mb-0">Belum ada sekolah mitra.</p>
      @endforelse
    </div>
  </div>
</div>
@endif
@endsection

@push('scripts')
<script>
document.querySelectorAll('.pilih-sekolah').forEach(cb => cb.addEventListener('change', () => {
  cb.closest('form').querySelectorAll('.pilih-mhs').forEach(k => k.checked = cb.checked);
}));
{
  const semua = document.getElementById('semua');
  if (semua) {
    const kotak = () => [...document.querySelectorAll('.pilih')];
    const tujuan = document.getElementById('tujuan');
    const segarkan = () => {
      const pilih = kotak().filter(k => k.checked);
      document.getElementById('jml').innerText = pilih.length;
      document.getElementById('btnTempat').disabled = pilih.length === 0 || !tujuan.value;
      semua.checked = pilih.length > 0 && pilih.length === kotak().length;
      semua.indeterminate = pilih.length > 0 && pilih.length < kotak().length;
      const namaTujuan = tujuan.selectedOptions[0]?.text.split(' · ')[1]?.replace(/\s\(\d+.*$/, '') || '';
      const pindah = pilih.filter(k => k.dataset.sekolah && k.dataset.sekolah !== namaTujuan);
      const w = document.getElementById('peringatan');
      w.classList.toggle('d-none', pindah.length === 0);
      w.innerText = pindah.length ? pindah.length + ' mahasiswa terpilih sudah punya sekolah dan akan DIPINDAH ke sekolah tujuan.' : '';
    };
    semua.addEventListener('change', () => { kotak().forEach(k => k.checked = semua.checked); segarkan(); });
    document.addEventListener('change', e => { if (e.target.classList.contains('pilih') || e.target === tujuan) segarkan(); });
    document.getElementById('formTempat').addEventListener('submit', e => {
      const w = document.getElementById('peringatan').innerText;
      if (!confirm((w ? w + '\n\n' : '') + 'Tempatkan ' + document.getElementById('jml').innerText + ' mahasiswa ke sekolah terpilih?')) e.preventDefault();
    });
    segarkan();
  }
}
</script>
@endpush
