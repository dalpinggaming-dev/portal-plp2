    <form method="POST" action="{{ route('admin.pembagian.pengaturan') }}" enctype="multipart/form-data" class="row g-2 mt-1 collapse {{ ($tampil ?? false) ? 'show' : '' }}" id="formAtur">
      @csrf
      <div class="col-md-3"><label class="form-label small mb-0">Semester</label>
        <select class="form-select form-select-sm" name="semester">@foreach(['Ganjil', 'Genap'] as $sm)<option @selected($atur['semester'] === $sm)>{{ $sm }}</option>@endforeach</select></div>
      <div class="col-md-3"><label class="form-label small mb-0">Tahun akademik</label><input class="form-control form-control-sm" name="tahun_akademik" value="{{ $atur['tahun_akademik'] }}" placeholder="2026/2027"></div>
      <div class="col-md-3"><label class="form-label small mb-0">Kota</label><input class="form-control form-control-sm" name="kota" value="{{ $atur['kota'] }}"></div>
      <div class="col-md-3"><label class="form-label small mb-0">Tanggal dokumen</label><input class="form-control form-control-sm" type="date" name="tanggal_dokumen" value="{{ $atur['tanggal_dokumen'] }}"><div class="form-text">Kosong = tanggal hari ini.</div></div>
      <div class="col-md-4"><label class="form-label small mb-0">Jabatan penanda tangan</label><input class="form-control form-control-sm" name="jabatan_ttd" value="{{ $atur['jabatan_ttd'] }}"></div>
      <div class="col-md-4"><label class="form-label small mb-0">Nama penanda tangan</label><input class="form-control form-control-sm" name="nama_ttd" value="{{ $atur['nama_ttd'] }}" placeholder="Nama lengkap dan gelar"></div>
      <div class="col-md-4"><label class="form-label small mb-0">NIP</label><input class="form-control form-control-sm" name="nip_ttd" value="{{ $atur['nip_ttd'] }}"></div>
      <div class="col-md-6"><label class="form-label small mb-0">Kop baris 1</label><input class="form-control form-control-sm" name="kop_1" value="{{ $atur['kop_1'] }}"></div>
      <div class="col-md-6"><label class="form-label small mb-0">Kop baris 2</label><input class="form-control form-control-sm" name="kop_2" value="{{ $atur['kop_2'] }}"></div>
      <div class="col-md-6"><label class="form-label small mb-0">Kop baris 3</label><input class="form-control form-control-sm" name="kop_3" value="{{ $atur['kop_3'] }}"></div>
      <div class="col-md-6"><label class="form-label small mb-0">Logo kop (PNG/JPG, maks 2 MB)</label><input class="form-control form-control-sm" type="file" name="logo" accept="image/*"></div>
      <div class="col-12"><label class="form-label small mb-0">Alamat kop</label><input class="form-control form-control-sm" name="kop_alamat" value="{{ $atur['kop_alamat'] }}"></div>
      <div class="col-12"><hr class="my-1"><b class="small">Dokumen panitia (Daftar Peserta + Pas Foto)</b></div>
      <div class="col-md-8"><label class="form-label small mb-0">Kop baris panitia</label><input class="form-control form-control-sm" name="kop_panitia" value="{{ $atur['kop_panitia'] }}"></div>
      <div class="col-md-2"><label class="form-label small mb-0">Tahun kegiatan</label><input class="form-control form-control-sm" name="tahun_kegiatan" value="{{ $atur['tahun_kegiatan'] }}" placeholder="{{ date('Y') }}"></div>
      <div class="col-md-2"><label class="form-label small mb-0">Baris jurnal DPL</label><input class="form-control form-control-sm" type="number" min="5" max="30" name="jurnal_baris" value="{{ $atur['jurnal_baris'] }}"></div>
      <div class="col-md-2"><label class="form-label small mb-0">Jabatan 1</label><input class="form-control form-control-sm" name="ketua_jabatan" value="{{ $atur['ketua_jabatan'] }}"></div>
      <div class="col-md-6"><label class="form-label small mb-0">Nama Ketua Panitia</label><input class="form-control form-control-sm" name="ketua_nama" value="{{ $atur['ketua_nama'] }}"></div>
      <div class="col-md-4"><label class="form-label small mb-0">NIP Ketua</label><input class="form-control form-control-sm" name="ketua_nip" value="{{ $atur['ketua_nip'] }}"></div>
      <div class="col-md-2"><label class="form-label small mb-0">Jabatan 2</label><input class="form-control form-control-sm" name="sekretaris_jabatan" value="{{ $atur['sekretaris_jabatan'] }}"></div>
      <div class="col-md-6"><label class="form-label small mb-0">Nama Sekretaris</label><input class="form-control form-control-sm" name="sekretaris_nama" value="{{ $atur['sekretaris_nama'] }}"></div>
      <div class="col-md-4"><label class="form-label small mb-0">NIP Sekretaris</label><input class="form-control form-control-sm" name="sekretaris_nip" value="{{ $atur['sekretaris_nip'] }}"></div>
      <div class="col-12"><button class="btn btn-sm btn-primary">Simpan Pengaturan</button></div>
    </form>
