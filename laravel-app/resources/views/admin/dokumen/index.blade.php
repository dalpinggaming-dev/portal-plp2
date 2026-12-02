@php
  $F = \App\Support\FormatPlp::class;
  $mendatar = in_array($jenis, ['hadir', 'matriks'], true);
  $namaBulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  $libur = $hadirLibur;
  $jk = fn ($v) => ['Laki-laki' => 'L', 'Perempuan' => 'P'][$v] ?? '';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ \App\Http\Controllers\Admin\DokumenController::JENIS[$jenis] }} PLP-II {{ $atur['semester'] }} {{ str_replace('/', '-', $atur['tahun_akademik']) }}</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
@page { size: A4 {{ $mendatar ? 'landscape' : 'portrait' }}; margin: 12mm 14mm; }
body { background: #e9eef4; }
.lembar { width: {{ $mendatar ? '297mm' : '210mm' }}; min-height: {{ $mendatar ? '210mm' : '297mm' }}; margin: 16px auto; padding: 12mm 14mm; background: #fff;
  box-shadow: 0 4px 18px rgba(0,0,0,.12); font-family: "Times New Roman", Times, serif; font-size: 10.5pt; color: #000; }
.kop { display: flex; align-items: center; gap: 34px; border-bottom: 3px double #000; padding-bottom: 6px; }
.kop img, .kop .logo-kosong { width: 78px; height: 78px; object-fit: contain; flex: none; }
.kop .logo-kosong { border: 1px dashed #aaa; font: 8pt sans-serif; color: #999; display: grid; place-items: center; text-align: center; }
.kop .teks { flex: 0 1 auto; text-align: center; line-height: 1.2; }
.kop .k1 { font-size: 11.5pt; } .kop .k2 { font-size: 14pt; font-weight: 700; } .kop .k3, .kop .k4 { font-size: 10.5pt; } .kop .al { font-size: 7.5pt; }
.judul { text-align: center; font-weight: 700; font-family: Calibri, "Segoe UI", Arial, sans-serif; font-size: 12.5pt; margin: 12px 0 10px; }
.identitas td { padding: 1px 4px 1px 0; vertical-align: top; font-size: 10pt; }
.identitas td:first-child { font-weight: 700; font-family: Calibri, Arial, sans-serif; white-space: nowrap; width: 140px; }
table.t { width: 100%; border-collapse: collapse; margin-top: 6px; }
table.t th, table.t td { border: 1px solid #000; padding: 2px 5px; }
table.t th { text-align: center; font-weight: 400; font-size: 9.5pt; }
table.t td.c { text-align: center; }
table.t thead { display: table-header-group; }
table.t tr { page-break-inside: avoid; }
.hadir th.tgl, .hadir td.tgl { width: 20px; padding: 2px 0; font-size: 8.5pt; }
.hadir td { height: 20px; font-size: 9.5pt; }
.foto td { font-size: 10pt; }
.foto .pf { width: 2.6cm; height: 3.4cm; object-fit: cover; display: block; margin: 3px auto; }
.foto .pf-kosong { width: 2.6cm; height: 3.4cm; border: 1px dashed #999; margin: 3px auto; display: grid; place-items: center; font-size: 8pt; color: #888; }
.jurnal td { height: 38px; }
.ttd { width: 40%; margin-left: auto; margin-top: 22px; line-height: 1.35; font-family: Calibri, Arial, sans-serif; font-size: 10pt; }
.ttd .ruang { height: 58px; }
.ttd2 { display: flex; justify-content: space-between; margin-top: 20px; text-align: center; font-family: Calibri, Arial, sans-serif; font-size: 10pt; line-height: 1.35; page-break-inside: avoid; }
.ttd2 > div { width: 42%; } .ttd2 .ruang { height: 58px; }
.matriks th, .matriks td { font-size: 9pt; }
.matriks .jenjang td { background: #f2f2f2; font-weight: 700; }
.atur { max-width: 297mm; margin: 16px auto; }
@media print {
  body { background: #fff; }
  .no-print { display: none !important; }
  .lembar { margin: 0; padding: 0; box-shadow: none; width: auto; min-height: auto; page-break-after: always; }
  .lembar:last-child { page-break-after: auto; }
}
</style>
</head>
<body>
<div class="atur no-print">
  <div class="card p-3">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-3"><label class="form-label small mb-0">Jenis dokumen</label>
        <select class="form-select form-select-sm" name="jenis" onchange="this.form.submit()">
          @foreach(\App\Http\Controllers\Admin\DokumenController::JENIS as $k => $v)<option value="{{ $k }}" @selected($jenis === $k)>{{ $v }}</option>@endforeach
        </select></div>
      <div class="col-md-3"><label class="form-label small mb-0">Sekolah</label>
        <select class="form-select form-select-sm" name="sekolah" onchange="this.form.submit()">
          <option value="">{{ $jenis === 'matriks' ? 'Semua sekolah' : 'Semua sekolah yang berisi peserta' }}</option>
          @foreach($semuaSekolah as $o)<option value="{{ $o->id }}" @selected(request('sekolah') == $o->id)>{{ $o->nama }}</option>@endforeach
        </select></div>
      @if($jenis === 'hadir')
        <div class="col-md-2"><label class="form-label small mb-0">Dari tanggal</label><input class="form-control form-control-sm" type="date" name="mulai" value="{{ $hadirMulai }}" onchange="this.form.submit()"></div>
        <div class="col-md-2"><label class="form-label small mb-0">Sampai tanggal</label><input class="form-control form-control-sm" type="date" name="selesai" value="{{ $hadirSelesai }}" onchange="this.form.submit()"></div>
        <div class="col-md-2 small">Lewati hari:
          <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="libur[]" value="0" id="lMg" @checked(in_array(0, $libur, true)) onchange="this.form.submit()"><label class="form-check-label" for="lMg">Minggu</label></div>
          <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="libur[]" value="6" id="lSb" @checked(in_array(6, $libur, true)) onchange="this.form.submit()"><label class="form-check-label" for="lSb">Sabtu</label></div>
        </div>
      @endif
      <div class="col-12 d-flex flex-wrap gap-2 align-items-center">
        @if($jenis === 'hadir')<span class="small"><b>Periode:</b> {{ \App\Support\FormatPlp::tanggal($hadirMulai) }} – {{ \App\Support\FormatPlp::tanggal($hadirSelesai) }} · {{ count($bulanHadir) }} bulan ({{ count($bulanHadir) }} lembar per sekolah)</span>@endif
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">🖨 Cetak / Simpan PDF</button>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#formAtur">Pengaturan dokumen</button>
        <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.foto.index') }}">Kelola Pas Foto</a>
        <span class="small text-secondary">Pilih printer "Simpan sebagai PDF", A4 {{ $mendatar ? 'Landscape' : 'Portrait' }}, matikan Header &amp; footer.</span>
      </div>
    </form>
    @if(session('success'))<div class="alert alert-success py-1 mt-2 mb-0 small">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger py-1 mt-2 mb-0 small">{{ $errors->first() }}</div>@endif
    @include('admin.pembagian._pengaturan', ['tampil' => $errors->any()])
  </div>
</div>

{{-- ================= MATRIKS ================= --}}
@if($jenis === 'matriks')
<section class="lembar">
  <div class="judul">REKAPAN PEMBAGIAN LOKASI PLP-II SEMESTER {{ strtoupper($atur['semester']) }} TA {{ $atur['tahun_akademik'] }}</div>
  <table class="t matriks">
    <thead><tr><th>NO</th><th>NAMA SEKOLAH</th><th>PLP</th><th>DPL</th>@foreach($kolomProdi as $kp)<th>{{ $kp }}</th>@endforeach</tr></thead>
    <tbody>
    @php $no = 0; $tot = array_fill_keys($kolomProdi, 0); $totAll = 0; $jenjangLalu = null; @endphp
    @foreach($sekolah as $s)
      @if($s->jenjang !== $jenjangLalu)
        <tr class="jenjang"><td colspan="{{ 4 + count($kolomProdi) }}">{{ $s->jenjang ?? 'Belum berjenjang' }}</td></tr>
        @php $jenjangLalu = $s->jenjang; @endphp
      @endif
      @php $no++; $hit = $s->pesertas->countBy(fn ($p) => $F::prodi($p->prodi)); $totAll += $s->pesertas->count(); @endphp
      <tr>
        <td class="c">{{ $no }}</td><td>{{ strtoupper($s->nama) }}</td><td class="c"><b>{{ $s->pesertas->count() }}</b></td>
        <td>@foreach($s->dpls as $d)<div>{{ $d->nama }}</div>@endforeach</td>
        @foreach($kolomProdi as $kp)
          @php $n = $hit[$kp] ?? 0; $tot[$kp] += $n; @endphp
          <td class="c">{{ $n ?: '' }}</td>
        @endforeach
      </tr>
    @endforeach
    <tr><td colspan="2" class="c"><b>JUMLAH</b></td><td class="c"><b>{{ $totAll }}</b></td><td></td>@foreach($kolomProdi as $kp)<td class="c"><b>{{ $tot[$kp] }}</b></td>@endforeach</tr>
    </tbody>
  </table>
</section>
@endif

{{-- ================= DAFTAR HADIR ================= --}}
@if($jenis === 'hadir')
  @foreach($sekolah as $s)
    @foreach($bulanHadir as $ym => $hari)
    <section class="lembar">
      <div class="judul">DAFTAR HADIR MAHASISWA PESERTA PLP-II TAHUN {{ substr($ym, 0, 4) }}</div>
      <div class="d-flex justify-content-between">
        <table class="identitas">
          <tr><td>SATUAN PENDIDIKAN</td><td>:</td><td><b>{{ strtoupper($s->nama) }}</b></td></tr>
          <tr><td>DOSEN PEMBIMBING</td><td>:</td><td>@forelse($s->dpls as $d)<div>{{ $d->nama }}</div>@empty - @endforelse</td></tr>
          <tr><td>JUMLAH PESERTA</td><td>:</td><td>{{ $s->pesertas->count() }}</td></tr>
        </table>
        <table class="identitas"><tr><td style="width:auto">BULAN</td><td>:</td><td>{{ $namaBulan[(int) substr($ym, 5, 2)] }} {{ substr($ym, 0, 4) }}</td></tr></table>
      </div>
      <table class="t hadir">
        <thead>
          <tr><th rowspan="2" style="width:28px">NO</th><th rowspan="2" style="width:95px">NPM</th><th rowspan="2">NAMA MAHASISWA</th><th rowspan="2" style="width:28px">L/P</th><th rowspan="2" style="width:80px">PRODI</th><th colspan="{{ count($hari) }}">TANGGAL KEHADIRAN</th></tr>
          <tr>@foreach($hari as $h)<th class="tgl">{{ $h }}</th>@endforeach</tr>
        </thead>
        <tbody>
        @forelse($s->pesertas as $i => $p)
          <tr><td class="c">{{ $i + 1 }}</td><td class="c">{{ $p->nim }}</td><td>{{ $p->nama }}</td><td class="c">{{ $jk($p->jenis_kelamin) }}</td><td class="c">{{ $F::prodi($p->prodi) }}</td>@foreach($hari as $h)<td class="tgl"></td>@endforeach</tr>
        @empty
          <tr><td colspan="{{ 5 + count($hari) }}" class="c">Belum ada peserta.</td></tr>
        @endforelse
        </tbody>
      </table>
      <div class="ttd">{{ $atur['kota'] }}, ………………………… {{ substr($ym, 0, 4) }}<br>Kepala Sekolah<div class="ruang"></div>______________________________<br>NIP.</div>
    </section>
    @endforeach
  @endforeach
  @if(! $bulanHadir)<div class="atur"><div class="alert alert-info">Tidak ada hari dalam rentang tanggal yang dipilih.</div></div>@endif
@endif

{{-- ================= DAFTAR PESERTA + PAS FOTO ================= --}}
@if($jenis === 'foto')
  @foreach($sekolah as $s)
  <section class="lembar">
    @include('admin.dokumen._kop', ['baris3' => $atur['kop_panitia']])
    <div class="judul">DAFTAR PESERTA PLP II TAHUN {{ $tahunKegiatan }}</div>
    <table class="identitas">
      <tr><td>NAMA SEKOLAH</td><td>:</td><td><b>{{ strtoupper($s->nama) }}</b></td></tr>
      <tr><td>DOSEN PEMBIMBING</td><td>:</td><td>@forelse($s->dpls as $d)<div>{{ $d->nama }}</div>@empty - @endforelse</td></tr>
    </table>
    <table class="t foto">
      <thead><tr><th style="width:30px">NO</th><th style="width:100px">NPM</th><th>NAMA MAHASISWA</th><th style="width:80px">PROGRAM STUDI</th><th style="width:3.1cm">PAS PHOTO</th><th style="width:5.2cm">KETERANGAN</th></tr></thead>
      <tbody>
      @forelse($s->pesertas as $i => $p)
        <tr>
          <td class="c">{{ $i + 1 }}</td><td class="c">{{ $p->nim }}</td><td>{{ $p->nama }}</td><td class="c">{{ $F::prodi($p->prodi) }}</td>
          <td>@if($p->foto_path)<img class="pf" src="{{ route('admin.foto.tampil', $p) }}" alt="Foto {{ $p->nama }}">@else<div class="pf-kosong">Belum ada foto</div>@endif</td>
          <td>IPK : {{ $F::ipk($p->ipk) }}<br><br>Semester : {{ $F::semester($p->semester) }}<br><br>Alamat : {{ $p->alamat ?: '-' }}</td>
        </tr>
      @empty
        <tr><td colspan="6" class="c">Belum ada peserta.</td></tr>
      @endforelse
      </tbody>
    </table>
    <div class="ttd2">
      <div>&nbsp;<br>{{ $atur['ketua_jabatan'] }}<div class="ruang"></div><b>{{ $atur['ketua_nama'] ?: '...............................' }}</b><br>NIP. {{ $atur['ketua_nip'] }}</div>
      <div>{{ $atur['kota'] }}, {{ $F::tanggal($atur['tanggal_dokumen']) }}<br>{{ $atur['sekretaris_jabatan'] }}<div class="ruang"></div><b>{{ $atur['sekretaris_nama'] ?: '...............................' }}</b><br>NIP. {{ $atur['sekretaris_nip'] }}</div>
    </div>
  </section>
  @endforeach
@endif

{{-- ================= JURNAL KUNJUNGAN DPL ================= --}}
@if($jenis === 'jurnal')
  @foreach($sekolah as $s)
  <section class="lembar">
    @include('admin.dokumen._kop', ['baris3' => $atur['kop_panitia']])
    <div class="judul"><i>JURNAL KUNJUNGAN DOSEN PEMBIMBING PLP II</i></div>
    <table class="identitas">
      <tr><td>NAMA SEKOLAH</td><td>:</td><td><b>{{ strtoupper($s->nama) }}</b></td></tr>
      <tr><td>DOSEN PEMBIMBING</td><td>:</td><td>@forelse($s->dpls as $d)<div>{{ $d->nama }}</div>@empty - @endforelse</td></tr>
    </table>
    <table class="t jurnal">
      <thead><tr><th style="width:34px"><b>No</b></th><th style="width:20%"><b>Hari/Tanggal</b></th><th><b>Materi Bimbingan</b></th><th style="width:25%"><b>Catatan Pembimbing</b></th><th style="width:16%"><b>Tanda Tangan</b></th></tr></thead>
      <tbody>@for($i = 1; $i <= (int) ($atur['jurnal_baris'] ?: 16); $i++)<tr><td class="c">{{ $i }}</td><td></td><td></td><td></td><td></td></tr>@endfor</tbody>
    </table>
    <div class="ttd">{{ $atur['kota'] }}, ………………………… {{ $tahunKegiatan }}<br>Kepala Sekolah<div class="ruang"></div>______________________________<br>NIP.</div>
  </section>
  @endforeach
@endif

@if($jenis !== 'matriks' && $sekolah->isEmpty())
<div class="atur"><div class="alert alert-info">Belum ada sekolah yang berisi peserta. Lakukan pembagian lokasi terlebih dahulu.</div></div>
@endif
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
