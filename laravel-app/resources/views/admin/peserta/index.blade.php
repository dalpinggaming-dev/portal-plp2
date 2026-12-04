@extends('layouts.app')
@section('title', 'Data Peserta PLP-II')
@section('content')
@if(session('gagal_impor'))
  <div class="alert alert-warning"><b>Baris yang tidak diimpor:</b><ul class="mb-0">@foreach(session('gagal_impor') as $g)<li>{{ $g }}</li>@endforeach</ul></div>
@endif
<div class="d-flex justify-content-end flex-wrap gap-2 mb-2">
  <a class="btn btn-outline-success" href="{{ route('admin.rekap.biodata') }}" title="Mahasiswa, DPL, Kepsek/Wakasek/Guru Pamong, dan lembar per sekolah"><i class="bi bi-file-earmark-spreadsheet"></i> Unduh Rekapan Biodata (Excel)</a>
  <a class="btn btn-primary" href="{{ route('admin.peserta.create') }}"><i class="bi bi-person-plus"></i> Tambah Peserta Manual</a>
</div>
@if($jumlahDobel > 0 && ! request()->boolean('dobel'))
  <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2 py-2">
    <i class="bi bi-exclamation-triangle"></i>
    <span>Ada <b>{{ $jumlahDobel }}</b> peserta dengan <b>nama yang sama</b> tetapi NPM/email berbeda (kemungkinan salah ketik NPM atau mendaftar dua kali).</span>
    <a class="btn btn-sm btn-warning ms-auto" href="{{ route('admin.peserta.index', ['dobel' => 1]) }}">Periksa sekarang</a>
  </div>
@endif
@if(request()->boolean('dobel'))
  <div class="alert alert-info py-2 small mb-2"><i class="bi bi-people"></i> Menampilkan <b>kemungkinan dobel</b> (nama sama). Bandingkan NPM, email, dan waktu daftar; hapus yang salah melalui <b>Detail</b>, lalu perbaiki/hapus barisnya juga di Spreadsheet jawaban agar tidak muncul lagi saat ditarik. <a href="{{ route('admin.peserta.index') }}">Tampilkan semua</a></div>
@endif
<div class="card p-3 mb-3">
  <form method="GET" class="row g-2 align-items-end mb-2" id="formFilter">
    <div class="col-md-3"><label class="form-label small mb-0">Cari</label><input class="form-control form-control-sm" name="q" value="{{ request('q') }}" placeholder="Nama, NIM/NPM, atau email"></div>
    <div class="col-md-3"><label class="form-label small mb-0">Program studi</label>
      <select class="form-select form-select-sm" name="prodi" onchange="this.form.submit()"><option value="">Semua prodi</option>@foreach($daftarProdi as $pr)<option @selected(request('prodi') === $pr)>{{ $pr }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label small mb-0">Status</label>
      <select class="form-select form-select-sm" name="status" onchange="this.form.submit()"><option value="">Semua status</option>@foreach(\App\Models\Peserta::STATUS as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label small mb-0">Sekolah</label>
      <select class="form-select form-select-sm" name="sekolah" onchange="this.form.submit()"><option value="">Semua</option><option value="belum" @selected(request('sekolah') === 'belum')>Belum ditempatkan</option>@foreach($daftarSekolah as $sk)<option value="{{ $sk->id }}" @selected(request('sekolah') == $sk->id)>{{ $sk->nama }}</option>@endforeach</select></div>
    <div class="col-md-1"><label class="form-label small mb-0">L/P</label>
      <select class="form-select form-select-sm" name="jk" onchange="this.form.submit()"><option value="">Semua</option>@foreach(\App\Models\Peserta::JENIS_KELAMIN as $j)<option @selected(request('jk') === $j)>{{ $j }}</option>@endforeach</select></div>
    <div class="col-md-1"><label class="form-label small mb-0">Semester</label>
      <select class="form-select form-select-sm" name="semester" onchange="this.form.submit()"><option value="">Semua</option>@foreach($daftarSemester as $sm)<option @selected(request('semester') == $sm)>{{ $sm }}</option>@endforeach</select></div>
    <div class="col-12 d-flex flex-wrap gap-2 align-items-center">
      <div class="form-check form-check-inline mb-0 me-2"><input class="form-check-input" type="checkbox" name="dobel" value="1" id="fDobel" @checked(request()->boolean('dobel')) onchange="this.form.submit()"><label class="form-check-label small" for="fDobel">Kemungkinan dobel</label></div>
      <select class="form-select form-select-sm" style="max-width:170px" name="urut" onchange="this.form.submit()"><option value="">Urut: terbaru</option><option value="nama" @selected(request('urut') === 'nama')>Urut: nama A–Z</option></select>
      <select class="form-select form-select-sm" style="max-width:150px" name="per" onchange="this.form.submit()"><option value="25">25 per halaman</option><option value="100" @selected(request('per') == 100)>100 per halaman</option></select>
      <button class="btn btn-sm btn-primary">Cari</button>
      @if(request()->hasAny(['q', 'prodi', 'status', 'sekolah', 'jk', 'semester', 'dobel']))<a class="btn btn-sm btn-link" href="{{ route('admin.peserta.index') }}">Hapus filter</a>@endif
      <span class="small text-secondary ms-auto">Ditemukan <b>{{ $daftar->total() }}</b> peserta</span>
    </div>
  </form>
  <hr class="my-2">
  <div class="row g-2 align-items-end">
    <form class="col-lg-6 d-flex gap-2" method="POST" action="{{ route('admin.peserta.impor') }}" enctype="multipart/form-data">
      @csrf
      <input class="form-control" type="file" name="berkas_impor" accept=".xlsx,.csv" required aria-label="File Excel atau CSV jawaban Google Form">
      <button class="btn btn-outline-primary text-nowrap"><i class="bi bi-upload"></i> Impor Data</button>
    </form>
    @php $gf = \App\Models\Pengaturan::semua(); @endphp
    <div class="col-lg-6 d-flex flex-wrap gap-2 align-items-center justify-content-lg-end">
      <form method="POST" action="{{ route('admin.peserta.tarik-gform') }}" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').innerHTML='Menarik data…'">
        @csrf
        <button class="btn btn-success text-nowrap" @disabled(! $gf['gform_webapp_url'] && ! $gf['gsheet_url'])><i class="bi bi-cloud-download"></i> Tarik dari Google Form</button>
      </form>
      <button class="btn btn-outline-secondary btn-sm text-nowrap" type="button" data-bs-toggle="collapse" data-bs-target="#sambunganGform"><i class="bi bi-gear"></i> Sambungan Google Form</button>
    </div>
  </div>
  @if($gf['gsheet_url'] && $gf['gsheet_sejak'])
    <div class="small text-success mt-1"><i class="bi bi-funnel"></i> Hanya menarik jawaban sejak <b>{{ \Illuminate\Support\Carbon::parse($gf['gsheet_sejak'])->translatedFormat('d F Y') }}</b>.</div>
  @endif
  @if($gf['gform_tarik_terakhir'])
    <div class="small text-secondary mt-1"><i class="bi bi-clock-history"></i> Tarik terakhir: {{ \Illuminate\Support\Carbon::parse($gf['gform_tarik_terakhir'])->translatedFormat('d M Y H:i') }} — {{ $gf['gform_tarik_hasil'] }}</div>
  @endif
  <div class="collapse {{ ($gf['gform_webapp_url'] || $gf['gsheet_url']) ? '' : 'show' }} mt-2" id="sambunganGform">
    <div class="border rounded p-3 bg-light">
      <div class="fw-semibold mb-1"><i class="bi bi-table"></i> Cara 1 — Google Sheets jawaban (untuk hosting InfinityFree)</div>
      <p class="small text-secondary mb-2">Buka Spreadsheet jawaban Form → <b>Bagikan</b> → Akses umum: <b>Siapa saja yang memiliki link — Pelihat</b> → <b>Salin link</b>, lalu tempel di bawah. Perhatian: siapa pun yang memegang link ini dapat membaca data pendaftar, jadi jangan sebarkan link-nya.</p>
      <form method="POST" action="{{ route('admin.peserta.gform-atur') }}" class="mb-1">
        @csrf
        <div class="input-group input-group-sm">
          <input class="form-control" type="text" name="gsheet_url" value="{{ old('gsheet_url', $gf['gsheet_url']) }}" placeholder="https://docs.google.com/spreadsheets/d/…/edit?usp=sharing">
          <button class="btn btn-primary">Simpan</button>
        </div>
        <div class="form-text">Bila diisi, tombol <b>Tarik dari Google Form</b> memakai Google Sheets ini. Kosongkan lalu Simpan untuk kembali memakai Web App (Cara 2).</div>
      </form>
      <form method="POST" action="{{ route('admin.peserta.gform-atur') }}" class="row g-2 align-items-end mt-1">
        @csrf
        <div class="col-auto">
          <label class="form-label small mb-1">Tarik jawaban sejak tanggal</label>
          <input class="form-control form-control-sm" type="date" name="gsheet_sejak" value="{{ old('gsheet_sejak', $gf['gsheet_sejak']) }}">
        </div>
        <div class="col-auto"><button class="btn btn-sm btn-primary">Simpan</button></div>
        <div class="col-12 col-lg"><div class="form-text mt-0">Isi dengan tanggal pembukaan pendaftaran semester berjalan. Jawaban sebelum tanggal ini (semester lalu) tidak ikut ditarik. Kosongkan lalu Simpan untuk menarik semua jawaban.</div></div>
      </form>
      <hr class="my-2">
      <div class="fw-semibold mb-1"><i class="bi bi-link-45deg"></i> Cara 2 — Web App Apps Script (untuk server kampus/berbayar; diblokir di InfinityFree)</div>
      <p class="small text-secondary mb-2">Situs mengambil jawaban Google Form secara aman melalui Web App Apps Script yang dilindungi token. Cocok untuk hosting yang memblokir kiriman otomatis (InfinityFree). Panduan pemasangan: <code>google-apps-script/Kode.gs</code>.</p>
      <div class="row g-2 align-items-end">
        <div class="col-lg-6">
          <label class="form-label small mb-1">Token untuk Apps Script (salin ke <code>FORM_TOKEN</code>)</label>
          <div class="input-group input-group-sm">
            <input class="form-control font-monospace" id="gformToken" value="{{ \App\Http\Controllers\Admin\GoogleFormController::token() }}" readonly>
            <button class="btn btn-outline-secondary" type="button" onclick="const i=document.getElementById('gformToken');i.select();try{navigator.clipboard.writeText(i.value)}catch(e){document.execCommand('copy')}this.innerText='Tersalin ✓'">Salin</button>
          </div>
        </div>
        <form class="col-lg-6" method="POST" action="{{ route('admin.peserta.gform-atur') }}">
          @csrf
          <label class="form-label small mb-1">URL Web App (berakhiran <code>/exec</code>)</label>
          <div class="input-group input-group-sm">
            <input class="form-control" type="url" name="gform_webapp_url" value="{{ old('gform_webapp_url', $gf['gform_webapp_url']) }}" placeholder="https://script.google.com/macros/s/…/exec" required>
            <button class="btn btn-primary">Simpan</button>
          </div>
        </form>
      </div>
      <form method="POST" action="{{ route('admin.peserta.gform-atur') }}" class="mt-2" onsubmit="return confirm('Buat token baru? Token lama di Apps Script tidak berlaku lagi.')">
        @csrf <input type="hidden" name="token_baru" value="1">
        <button class="btn btn-link btn-sm p-0 text-danger">Buat token baru</button>
        <span class="small text-secondary">— hanya bila token bocor.</span>
      </form>
    </div>
  </div>
  <div class="form-text">Impor data pendaftar: file <b>Excel (.xlsx)</b> atau <b>CSV</b> dari jawaban Google Form (Spreadsheet → File → Download). Kolom wajib: <b>email</b>, <b>NIM/NPM</b>, dan <b>nama</b>. Kolom lain (prodi, nomor kontak, sekolah pilihan, tautan berkas) ikut tersimpan. Data yang sudah ada (NIM/email sama) diperbarui, bukan diduplikasi; peserta yang sudah <b>Terverifikasi</b> atau <b>Ditolak</b> tidak diubah.</div>
</div>
<form id="formMassal" method="POST" action="{{ route('admin.peserta.verifikasi-massal') }}">@csrf</form>
<div class="card p-3">
  <div class="d-flex flex-wrap align-items-center gap-2 mb-2 p-2 rounded bg-light" id="barMassal">
    <span class="small"><b id="jmlPilih">0</b> peserta dipilih</span>
    <button type="submit" form="formMassal" class="btn btn-sm btn-success" id="btnMassal" disabled
      onclick="return confirm('Verifikasi ' + document.getElementById('jmlPilih').innerText + ' peserta terpilih dan buat akun login mereka?')">
      <i class="bi bi-patch-check"></i> Verifikasi &amp; Buat Akun Terpilih
    </button>
    <span class="small text-secondary">Peserta yang sudah terverifikasi otomatis dilewati. Tips: filter status <b>Menunggu Verifikasi</b>, lalu centang semua.</span>
  </div>
  <div class="table-responsive"><table class="table align-middle">
    <thead><tr><th style="width:36px"><input class="form-check-input" type="checkbox" id="pilihSemua" aria-label="Pilih semua di halaman ini"></th><th>Nama</th><th>NIM/NPM</th><th>L/P</th><th>Prodi</th><th>Smt</th><th>IPK</th><th>Sekolah Mitra</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse($daftar as $p)
      <tr>
        <td>@if($p->status !== 'terverifikasi')<input class="form-check-input pilih" type="checkbox" name="ids[]" value="{{ $p->id }}" form="formMassal" aria-label="Pilih {{ $p->nama }}">@endif</td>
        <td class="fw-semibold">{{ $p->nama }}<div class="small text-secondary fw-normal">{{ $p->email }}</div></td><td>{{ $p->nim }}</td>
        <td>{{ ['Laki-laki' => 'L', 'Perempuan' => 'P'][$p->jenis_kelamin] ?? '—' }}</td><td class="small">{{ $p->prodi }}</td>
        <td>{{ $p->semester ?? '—' }}</td><td>{{ $p->ipk ? str_replace('.', ',', $p->ipk) : '—' }}</td>
        <td class="small">{{ $p->sekolahMitra->nama ?? '—' }}</td>
        <td><span class="badge badge-{{ $p->status }}">{{ $p->statusLabel() }}</span></td>
        <td><a class="btn btn-sm btn-primary" href="{{ route('admin.peserta.show', $p) }}">Detail</a></td>
      </tr>
    @empty
      <tr><td colspan="10" class="text-secondary">Tidak ada data.</td></tr>
    @endforelse
    </tbody></table></div>
  {{ $daftar->links('pagination::bootstrap-5') }}
</div>
@endsection

@push('scripts')
<script>
{
  const semua = document.getElementById('pilihSemua');
  const kotak = () => [...document.querySelectorAll('.pilih')];
  const segarkan = () => {
    const n = kotak().filter(k => k.checked).length;
    document.getElementById('jmlPilih').innerText = n;
    document.getElementById('btnMassal').disabled = n === 0;
    semua.checked = n > 0 && n === kotak().length;
    semua.indeterminate = n > 0 && n < kotak().length;
  };
  semua.addEventListener('change', () => { kotak().forEach(k => k.checked = semua.checked); segarkan(); });
  document.addEventListener('change', e => { if (e.target.classList.contains('pilih')) segarkan(); });
  segarkan();
}
</script>
@endpush
