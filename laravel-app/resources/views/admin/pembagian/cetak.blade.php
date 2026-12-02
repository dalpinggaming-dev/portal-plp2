<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Rekapan Pembagian Lokasi PLP-II {{ $atur['semester'] }} {{ str_replace('/', '-', $atur['tahun_akademik']) }}</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
@page { size: A4 portrait; margin: 15mm 18mm; }
body { background: #e9eef4; }
.lembar { width: 210mm; min-height: 297mm; margin: 16px auto; padding: 15mm 18mm; background: #fff; box-shadow: 0 4px 18px rgba(0,0,0,.12);
  font-family: "Times New Roman", Times, serif; font-size: 11pt; color: #000; }
.kop { display: flex; align-items: center; justify-content: flex-start; gap: 34px; border-bottom: 3px double #000; padding-bottom: 6px; }
.kop img, .kop .logo-kosong { width: 82px; height: 82px; object-fit: contain; flex: none; }
.kop .logo-kosong { border: 1px dashed #aaa; font: 8pt sans-serif; color: #999; display: grid; place-items: center; text-align: center; }
.kop .teks { flex: 0 1 auto; padding-right: 8px; text-align: center; font-family: Calibri, "Segoe UI", Arial, sans-serif; line-height: 1.2; }
.kop .k1 { font-size: 12pt; letter-spacing: .3px; }
.kop .k2 { font-size: 15pt; font-weight: 700; }
.kop .k3, .kop .k4 { font-size: 11pt; }
.kop .al { font-size: 7.5pt; margin-top: 2px; }
.judul { text-align: center; font-weight: 700; font-family: Calibri, "Segoe UI", Arial, sans-serif; font-size: 13pt; margin: 16px 0 12px; line-height: 1.3; }
.identitas td { padding: 1px 4px 1px 0; vertical-align: top; font-size: 10.5pt; }
.identitas td:first-child { font-weight: 700; font-family: Calibri, Arial, sans-serif; white-space: nowrap; width: 130px; }
table.rekap { width: 100%; border-collapse: collapse; margin-top: 6px; font-size: 10.5pt; }
table.rekap th, table.rekap td { border: 1px solid #000; padding: 3px 6px; }
table.rekap th { text-align: center; font-weight: 400; font-size: 10pt; }
table.rekap td.c { text-align: center; }
.ttd { width: 46%; margin-left: auto; margin-top: 28px; line-height: 1.35; }
.ttd .ruang { height: 64px; }
.atur { max-width: 210mm; margin: 16px auto; }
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
  <div class="card p-3 mb-2">
    <div class="d-flex flex-wrap align-items-center gap-2">
      <div class="flex-grow-1"><b>Rekap Pembagian Lokasi</b> · {{ $sekolah->count() }} sekolah · <b>{{ $sekolah->sum(fn ($x) => $x->pesertas->count()) }} peserta</b>. Klik <b>Cetak / Simpan PDF</b>, lalu pilih printer <b>"Simpan sebagai PDF"</b>, ukuran <b>A4</b>, dan matikan <b>Header &amp; footer</b>.</div>
      <form method="GET" class="d-flex gap-2">
        <select class="form-select form-select-sm" name="sekolah" onchange="this.form.submit()">
          <option value="">Semua sekolah yang berisi peserta</option>
          @foreach($semuaSekolah as $o)<option value="{{ $o->id }}" @selected(request('sekolah') == $o->id)>{{ $o->nama }}</option>@endforeach
        </select>
      </form>
      <button class="btn btn-primary btn-sm" onclick="window.print()">🖨 Cetak / Simpan PDF</button>
      <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#formAtur">Pengaturan dokumen</button>
    </div>
    @if(session('success'))<div class="alert alert-success py-1 mt-2 mb-0 small">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger py-1 mt-2 mb-0 small">{{ $errors->first() }}</div>@endif
    @include('admin.pembagian._pengaturan', ['tampil' => $errors->any() || ! $atur['nama_ttd']])
  </div>
</div>

@forelse($sekolah as $s)
<section class="lembar">
  <div class="kop">
    @if($logo)<img src="{{ $logo }}" alt="Logo">@else<div class="logo-kosong no-print">Logo<br>(atur di<br>pengaturan)</div>@endif
    <div class="teks">
      <div class="k1">{{ $atur['kop_1'] }}</div>
      <div class="k2">{{ $atur['kop_2'] }}</div>
      <div class="k3">{{ $atur['kop_3'] }}</div>
      <div class="k4">TAHUN AKADEMIK {{ $atur['tahun_akademik'] }}</div>
      <div class="al">{{ $atur['kop_alamat'] }}</div>
    </div>
  </div>

  <div class="judul">DAFTAR PESERTA PENGENALAN LAPANG PERSEKOLAHAN II (PLP-II)<br>SEMESTER {{ strtoupper($atur['semester']) }} TA {{ $atur['tahun_akademik'] }}</div>

  <table class="identitas">
    <tr><td>NAMA SEKOLAH</td><td>:</td><td><b>{{ strtoupper($s->nama) }}</b></td></tr>
    <tr><td>DOSEN PEMBIMBING</td><td>:</td><td>
      @forelse($s->dpls as $d)<div>{{ $d->nama }}</div>@empty<div>-</div>@endforelse
    </td></tr>
    <tr><td>JUMLAH PESERTA</td><td>:</td><td>{{ $s->pesertas->count() }} orang</td></tr>
  </table>

  <table class="rekap">
    <thead><tr><th style="width:40px">NO</th><th style="width:120px">NPM</th><th>NAMA MAHASISWA</th><th style="width:110px">PROGRAM STUDI</th><th style="width:60px">IPK</th><th style="width:120px">SEMESTER</th></tr></thead>
    <tbody>
    @forelse($s->pesertas as $i => $p)
      <tr><td class="c">{{ $i + 1 }}</td><td class="c">{{ $p->nim }}</td><td>{{ $p->nama }}</td><td class="c">{{ \App\Support\FormatPlp::prodi($p->prodi) }}</td><td class="c">{{ \App\Support\FormatPlp::ipk($p->ipk) }}</td><td class="c">{{ \App\Support\FormatPlp::semester($p->semester) }}</td></tr>
    @empty
      <tr><td colspan="6" class="c">Belum ada peserta.</td></tr>
    @endforelse
    </tbody>
  </table>

  <div class="ttd">
    {{ $atur['kota'] }}, {{ \App\Support\FormatPlp::tanggal($atur['tanggal_dokumen']) }}<br>
    {{ $atur['jabatan_ttd'] }}
    <div class="ruang"></div>
    {{ $atur['nama_ttd'] ?: '........................................' }}<br>
    NIP. {{ $atur['nip_ttd'] ?: '........................................' }}
  </div>
</section>
@empty
<div class="atur"><div class="alert alert-info">Belum ada sekolah yang berisi peserta. Lakukan pembagian lokasi terlebih dahulu.</div></div>
@endforelse
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
