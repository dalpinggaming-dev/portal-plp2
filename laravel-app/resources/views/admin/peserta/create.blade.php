@extends('layouts.app')
@section('title', 'Tambah Peserta Manual')
@section('content')
<div class="card p-4" style="max-width:860px">
  <p class="small text-secondary">Gunakan untuk mahasiswa yang tidak mendaftar lewat Google Form (misalnya terlambat atau susulan). Kolom bertanda <span class="text-danger">*</span> wajib diisi. Email dipakai untuk login peserta.</p>
  <form method="POST" action="{{ route('admin.peserta.store') }}" class="row g-3">
    @csrf
    <div class="col-md-8"><label class="form-label" for="nama">Nama lengkap (sesuai KTM) <span class="text-danger">*</span></label><input class="form-control" id="nama" name="nama" value="{{ old('nama') }}" required maxlength="150"></div>
    <div class="col-md-4"><label class="form-label" for="nim">NIM/NPM <span class="text-danger">*</span></label><input class="form-control" id="nim" name="nim" value="{{ old('nim') }}" required inputmode="numeric" maxlength="30"></div>
    <div class="col-md-6"><label class="form-label" for="email">Email (untuk login) <span class="text-danger">*</span></label><input class="form-control" type="email" id="email" name="email" value="{{ old('email') }}" required></div>
    <div class="col-md-6"><label class="form-label" for="no_hp">Nomor HP/WhatsApp</label><input class="form-control" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" inputmode="tel" placeholder="08xxxxxxxxxx"></div>
    <div class="col-md-6"><label class="form-label" for="prodi">Program studi <span class="text-danger">*</span></label>
      <select class="form-select" id="prodi" name="prodi" required><option value="">— Pilih —</option>@foreach($daftarProdi as $pr)<option @selected(old('prodi') === $pr)>{{ $pr }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label" for="jenis_kelamin">L/P</label>
      <select class="form-select" id="jenis_kelamin" name="jenis_kelamin"><option value="">—</option>@foreach(\App\Models\Peserta::JENIS_KELAMIN as $j)<option @selected(old('jenis_kelamin') === $j)>{{ $j }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label" for="semester">Semester</label><input class="form-control" type="number" min="1" max="14" id="semester" name="semester" value="{{ old('semester') }}"></div>
    <div class="col-md-2"><label class="form-label" for="ipk">IPK</label><input class="form-control" id="ipk" name="ipk" value="{{ old('ipk') }}" inputmode="decimal" placeholder="3,45"></div>
    <div class="col-md-6"><label class="form-label" for="alamat">Alamat domisili</label><input class="form-control" id="alamat" name="alamat" value="{{ old('alamat') }}"></div>
    <div class="col-md-6"><label class="form-label" for="sekolah_pilihan">Sekolah praktik yang diinginkan</label><input class="form-control" id="sekolah_pilihan" name="sekolah_pilihan" value="{{ old('sekolah_pilihan') }}"></div>
    <div class="col-12"><label class="form-label" for="catatan">Catatan admin</label><input class="form-control" id="catatan" name="catatan" value="{{ old('catatan') }}" placeholder="mis. pendaftar susulan, berkas diserahkan langsung"></div>
    <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="langsung_verifikasi" value="1" id="lv" @checked(old('langsung_verifikasi'))><label class="form-check-label" for="lv"><b>Langsung verifikasi &amp; buat akun login</b> (kata sandi awal ditampilkan setelah disimpan)</label></div></div>
    <div class="col-12 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-save"></i> Simpan Peserta</button><a class="btn btn-outline-secondary" href="{{ route('admin.peserta.index') }}">Batal</a></div>
  </form>
</div>
@endsection
