@extends('layouts.app')
@section('title', 'Detail Peserta')
@section('content')
@php $sandiAwal = $peserta->user?->sandi_awal; @endphp
@if(! session('akun') && $peserta->status === 'terverifikasi' && $peserta->user)
<div class="alert {{ $sandiAwal ? 'alert-light border' : 'alert-secondary' }} small">
  <i class="bi bi-person-lock"></i> <b>Akun login:</b> {{ $peserta->email }} —
  @if($sandiAwal)
    kata sandi awal <code class="fs-6" id="sandiAwal">{{ $sandiAwal }}</code> (belum diganti peserta)
    @php $wa = \App\Services\AkunPesertaService::tautanWa($peserta, $sandiAwal); @endphp
    <button type="button" class="btn btn-sm btn-outline-primary ms-1" onclick="navigator.clipboard.writeText(@js(\App\Services\AkunPesertaService::teksInfo($peserta, $sandiAwal))).then(()=>this.innerText='Tersalin')"><i class="bi bi-clipboard"></i> Salin info</button>
    @if($wa)<a class="btn btn-sm btn-success ms-1" href="{{ $wa }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> Kirim WA</a>@endif
  @elseif($peserta->user->must_change_password)
    kata sandi awal tidak tersimpan (akun dibuat sebelum fitur ini). Klik <b>Reset Kata Sandi</b> agar kata sandi awal baru tersimpan dan bisa dilihat di sini.
  @else
    peserta sudah mengganti kata sandinya sendiri. Jika lupa, gunakan <b>Reset Kata Sandi</b>.
  @endif
</div>
@endif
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
      <div class="d-flex gap-3 align-items-start mb-2">
        <div class="text-center">
          @if($peserta->foto_path)<img src="{{ route('admin.foto.tampil', $peserta) }}?v={{ md5($peserta->foto_path) }}" alt="Pas foto" style="width:78px;height:102px;object-fit:cover" class="rounded border">
          @else<div class="rounded border d-grid text-secondary small" style="width:78px;height:102px;place-items:center">Foto</div>@endif
          <form method="POST" action="{{ route('admin.foto.unggah', $peserta) }}" enctype="multipart/form-data">@csrf
            <label class="small text-primary mb-0" style="cursor:pointer">{{ $peserta->foto_path ? 'Ganti' : 'Unggah' }}<input type="file" name="foto" accept="image/*" class="d-none" onchange="this.form.submit()"></label></form>
        </div>
        <div class="flex-grow-1 d-flex justify-content-between align-items-start">
        <h2 class="h5 fw-bold mb-0">{{ $peserta->nama }}</h2>
        <span class="badge badge-{{ $peserta->status }}">{{ $peserta->statusLabel() }}</span>
        </div>
      </div>
      <dl class="row small mb-3">
        <dt class="col-5">NIM/NPM</dt><dd class="col-7">{{ $peserta->nim }}</dd>
        <dt class="col-5">Jenis kelamin</dt><dd class="col-7">{{ $peserta->jenis_kelamin ?? '—' }}</dd>
        <dt class="col-5">Email</dt><dd class="col-7">{{ $peserta->email }}</dd>
        <dt class="col-5">Nomor HP</dt><dd class="col-7">{{ $peserta->no_hp ?? '—' }}</dd>
        <dt class="col-5">Program studi</dt><dd class="col-7">{{ $peserta->prodi ?? '—' }}</dd>
        <dt class="col-5">Semester</dt><dd class="col-7">{{ $peserta->semester ?? '—' }}</dd>
        <dt class="col-5">IPK</dt><dd class="col-7">{{ $peserta->ipk ? str_replace('.', ',', $peserta->ipk) : '—' }}</dd>
        @if($peserta->alamat)<dt class="col-5">Alamat</dt><dd class="col-7">{{ $peserta->alamat }}</dd>@endif
        <dt class="col-5">Sekolah pilihan</dt><dd class="col-7">{{ $peserta->sekolah_pilihan ?? '—' }}</dd>
        <dt class="col-5">Sumber data</dt><dd class="col-7">{{ ['csv' => 'Impor CSV', 'excel' => 'Impor Excel', 'manual' => 'Input manual admin'][$peserta->sumber] ?? 'Google Form' }}</dd>
        <dt class="col-5">Login terakhir</dt><dd class="col-7">{{ $peserta->user?->last_login_at?->format('d/m/Y H:i') ?? 'Belum pernah' }}</dd>
        @if($peserta->catatan)<dt class="col-5">Catatan</dt><dd class="col-7">{{ $peserta->catatan }}</dd>@endif
      </dl>
      <div class="d-flex flex-wrap gap-2">
        @if($peserta->status !== 'terverifikasi')
          <form method="POST" action="{{ route('admin.peserta.verifikasi', $peserta) }}" onsubmit="return confirm('Verifikasi peserta dan buat akun login?')">@csrf<button class="btn btn-success"><i class="bi bi-patch-check"></i> Verifikasi &amp; Buat Akun</button></form>
        @else
          <button class="btn btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#formReset"><i class="bi bi-key"></i> Reset Kata Sandi</button>
        @endif
        @if($peserta->status !== 'ditolak')
          <button class="btn btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#formTolak">Tolak</button>
        @endif
        <button class="btn btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#formUbah"><i class="bi bi-pencil"></i> Ubah Data</button>
      </div>
      <form class="collapse mt-3 row g-2" id="formUbah" method="POST" action="{{ route('admin.peserta.update', $peserta) }}">
        @csrf @method('PUT')
        <div class="col-12"><label class="form-label small mb-0">Nama</label><input class="form-control form-control-sm" name="nama" value="{{ old('nama', $peserta->nama) }}" required></div>
        <div class="col-6"><label class="form-label small mb-0">NIM/NPM</label><input class="form-control form-control-sm" name="nim" value="{{ old('nim', $peserta->nim) }}" required></div>
        <div class="col-6"><label class="form-label small mb-0">Jenis kelamin</label><select class="form-select form-select-sm" name="jenis_kelamin"><option value="">—</option>@foreach(\App\Models\Peserta::JENIS_KELAMIN as $jk)<option @selected(old('jenis_kelamin', $peserta->jenis_kelamin) === $jk)>{{ $jk }}</option>@endforeach</select></div>
        <div class="col-12"><label class="form-label small mb-0">Program studi</label><input class="form-control form-control-sm" name="prodi" value="{{ old('prodi', $peserta->prodi) }}"></div>
        <div class="col-6"><label class="form-label small mb-0">Semester</label><input class="form-control form-control-sm" type="number" min="1" max="14" name="semester" value="{{ old('semester', $peserta->semester) }}"></div>
        <div class="col-6"><label class="form-label small mb-0">IPK</label><input class="form-control form-control-sm" name="ipk" inputmode="decimal" placeholder="3,45" value="{{ old('ipk', $peserta->ipk ? str_replace('.', ',', $peserta->ipk) : '') }}"></div>
        <div class="col-12"><label class="form-label small mb-0">Nomor HP</label><input class="form-control form-control-sm" name="no_hp" value="{{ old('no_hp', $peserta->no_hp) }}"></div>
        <div class="col-12"><label class="form-label small mb-0">Alamat</label><textarea class="form-control form-control-sm" name="alamat" rows="2">{{ old('alamat', $peserta->alamat) }}</textarea></div>
        <div class="col-12"><button class="btn btn-primary btn-sm">Simpan Perubahan</button></div>
      </form>
      @if($peserta->status === 'terverifikasi')
      <form class="collapse mt-3" id="formReset" method="POST" action="{{ route('admin.peserta.reset', $peserta) }}" onsubmit="return confirm('Reset kata sandi peserta? Kata sandi lama tidak berlaku lagi.')">
        @csrf
        <input class="form-control form-control-sm mb-2" name="sandi_baru" minlength="8" placeholder="Kata sandi baru (kosongkan = dibuat otomatis)">
        <button class="btn btn-primary btn-sm">Simpan Kata Sandi Baru</button>
      </form>
      @endif
      <form class="collapse mt-3" id="formTolak" method="POST" action="{{ route('admin.peserta.tolak', $peserta) }}">
        @csrf
        <textarea class="form-control mb-2" name="catatan" rows="2" placeholder="Alasan penolakan" required></textarea>
        <button class="btn btn-danger btn-sm">Simpan Penolakan</button>
      </form>
    </div>

    @if($peserta->data_form)
    <div class="card p-4 mb-4">
      <h2 class="h5 fw-bold">Data &amp; Lampiran Formulir</h2>
      <dl class="row small mb-0">
        @foreach($peserta->data_form as $judul => $nilai)
          <dt class="col-5">{{ $judul }}</dt>
          <dd class="col-7">
            @php $tautan = preg_split('/[\s,]+/', (string) $nilai, -1, PREG_SPLIT_NO_EMPTY); @endphp
            @if(collect($tautan)->every(fn ($t) => str_starts_with($t, 'http')))
              @foreach($tautan as $n => $t)
                <a class="btn btn-sm btn-outline-primary mb-1" href="{{ $t }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Buka{{ count($tautan) > 1 ? ' '.($n + 1) : '' }}</a>
              @endforeach
            @else
              {{ $nilai }}
            @endif
          </dd>
        @endforeach
      </dl>
    </div>
    @endif

    <div class="card p-4 mb-4">
      <h2 class="h5 fw-bold">Penempatan</h2>
      <form method="POST" action="{{ route('admin.peserta.penempatan', $peserta) }}">
        @csrf @method('PUT')
        <label class="form-label small" for="sekolah_mitra_id">Sekolah mitra</label>
        <select class="form-select mb-2" id="sekolah_mitra_id" name="sekolah_mitra_id">
          <option value="">— Belum ditempatkan —</option>
          @foreach($sekolah as $s)<option value="{{ $s->id }}" @selected($peserta->sekolah_mitra_id == $s->id)>{{ $s->nama }}{{ $peserta->sekolah_pilihan && \Illuminate\Support\Str::contains(\Illuminate\Support\Str::lower($peserta->sekolah_pilihan), \Illuminate\Support\Str::lower($s->nama)) ? ' ★ pilihan peserta' : '' }}</option>@endforeach
        </select>
        <div class="small mb-2 p-2 rounded bg-light"><b>DPL</b> (mengikuti sekolah): {{ $peserta->sekolahMitra?->dpls->pluck('nama')->join(' & ') ?: 'belum ditetapkan — atur di menu Sekolah Mitra' }}</div>
        <label class="form-label small" for="guru_pamong_id">Guru Pamong / Pembimbing sekolah</label>
        <select class="form-select mb-3" id="guru_pamong_id" name="guru_pamong_id">
          <option value="">— Pilih —</option>
          @foreach($pamong->filter(fn ($g) => ! $peserta->sekolah_mitra_id || ! $g->sekolah_mitra_id || $g->sekolah_mitra_id == $peserta->sekolah_mitra_id) as $g)<option value="{{ $g->id }}" @selected($peserta->guru_pamong_id == $g->id)>{{ $g->nama }} ({{ \App\Models\Pembimbing::PERAN[$g->peran] }}){{ $g->sekolahMitra ? ' — '.$g->sekolahMitra->nama : '' }}</option>@endforeach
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
