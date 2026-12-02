@extends('layouts.app')
@section('title', 'Konten Portal PLP-II')
@section('content')
<div class="card p-4" style="max-width:980px">
  <p class="small text-secondary">Isi halaman depan publik (<a href="{{ route('portal') }}" target="_blank">{{ route('portal') }}</a>). Sekolah Mitra serta Dosen &amp; Guru Pamong tampil otomatis dari data sistem (hanya nama, tanpa NIP/NIK/NPWP/HP).</p>
  <form method="POST" action="{{ route('admin.konten-portal.simpan') }}" class="row g-3" enctype="multipart/form-data">
    @csrf
    <div class="col-md-6"><label class="form-label">Salam di pojok kiri atas</label><input class="form-control" name="portal_salam" value="{{ old('portal_salam', $atur['portal_salam']) }}" placeholder="Selamat Datang, Mahasiswa PLP-II"></div>
    <div class="col-md-6"><label class="form-label">Link Google Form pendaftaran (versi /viewform)</label><input class="form-control" type="url" name="portal_form_url" value="{{ old('portal_form_url', $atur['portal_form_url']) }}"></div>
    <div class="col-md-6"><label class="form-label">Link verifikasi sertifikat SIM-PLP (opsional)</label><input class="form-control" type="url" name="portal_simplp_url" value="{{ old('portal_simplp_url', $atur['portal_simplp_url']) }}"></div>
    <div class="col-md-4"><label class="form-label">WA Admin</label><input class="form-control" name="portal_wa" value="{{ old('portal_wa', $atur['portal_wa']) }}"></div>
    <div class="col-md-4"><label class="form-label">Email</label><input class="form-control" type="email" name="portal_email" value="{{ old('portal_email', $atur['portal_email']) }}"></div>
    <div class="col-md-4"><label class="form-label">Laman UPT PPL</label><input class="form-control" name="portal_laman" value="{{ old('portal_laman', $atur['portal_laman']) }}"></div>
    <div class="col-12"><label class="form-label">Tambah foto galeri kegiatan (beranda)</label>
      <div class="row g-2"><div class="col-md-7"><input class="form-control" type="file" name="galeri[]" accept="image/*" multiple></div>
      <div class="col-md-5"><input class="form-control" name="galeri_judul" placeholder="Keterangan foto (opsional), mis. Pembekalan PLP-II"></div></div>
      <div class="form-text">Boleh pilih beberapa foto sekaligus (JPG/PNG, maks. 5 MB per foto). Foto baru tampil paling depan di galeri.</div>
      @php $gal = json_decode($atur['portal_galeri'] ?: '[]', true) ?: []; @endphp
      @if($gal)
        <div class="d-flex flex-wrap gap-2 mt-2">
          @foreach($gal as $i => $g)
            <div class="text-center small" style="width:110px">
              <img src="{{ route('portal.galeri', $i) }}" alt="" style="width:110px;height:80px;object-fit:cover" class="rounded border">
              <div class="text-truncate">{{ $g['judul'] ?? '' }}</div>
              <label class="text-danger"><input type="checkbox" name="hapus_galeri[]" value="{{ $i }}"> hapus</label>
            </div>
          @endforeach
        </div>
      @endif
      <div class="form-text">Foto bawaan (dokumentasi PLP-II Ganjil 2026/2027) selalu tampil setelah foto unggahan.</div>
    </div>
    <div class="col-12"><label class="form-label">Gambar alur pendaftaran (tombol "Lihat Dokumen Persyaratan")</label>
      <div class="d-flex gap-3 align-items-start">
        <img src="{{ $atur['portal_alur_path'] ? route('portal.alur') : asset('img/alur-pendaftaran-plp2.jpg') }}" alt="Alur pendaftaran saat ini" style="width:110px;border-radius:8px" class="border">
        <div><input class="form-control" type="file" name="alur" accept="image/*"><div class="form-text">Kosongkan bila tidak diganti. JPG/PNG, maks. 5 MB. Saat ini: {{ $atur['portal_alur_path'] ? 'gambar unggahan admin' : 'gambar bawaan Alur Pendaftaran PLP-II' }}.</div></div>
      </div></div>
    <div class="col-12"><label class="form-label">Jadwal kegiatan</label>
      <textarea class="form-control font-monospace" name="portal_jadwal" rows="6" placeholder="1–10 Desember 2026 | Pendaftaran PLP-II">{{ old('portal_jadwal', $atur['portal_jadwal']) }}</textarea>
      <div class="form-text">Satu baris satu kegiatan: <code>Waktu | Kegiatan</code></div></div>
    <div class="col-12"><label class="form-label">Pengumuman</label>
      <textarea class="form-control font-monospace" name="portal_pengumuman" rows="6" placeholder="2 Desember 2026 | Pendaftaran PLP-II dibuka | Silakan mengisi formulir melalui menu Pendaftaran.">{{ old('portal_pengumuman', $atur['portal_pengumuman']) }}</textarea>
      <div class="form-text">Satu baris satu pengumuman: <code>Tanggal | Judul | Isi</code>. Pengumuman terbaru tulis paling atas.</div></div>
    <div class="col-12"><label class="form-label">Unduhan dokumen</label>
      <textarea class="form-control font-monospace" name="portal_dokumen" rows="5" placeholder="Buku Panduan PLP-II | PDF | https://drive.google.com/...">{{ old('portal_dokumen', $atur['portal_dokumen']) }}</textarea>
      <div class="form-text">Satu baris satu dokumen: <code>Judul | Jenis (PDF/DOCX) | Link</code></div></div>
    <div class="col-12 d-flex gap-2"><button class="btn btn-primary">Simpan Konten</button><a class="btn btn-outline-secondary" href="{{ route('portal') }}" target="_blank">Lihat Portal</a></div>
  </form>
</div>
@endsection
