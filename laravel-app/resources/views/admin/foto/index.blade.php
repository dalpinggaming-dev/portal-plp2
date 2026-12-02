@extends('layouts.app')
@section('title', 'Pas Foto Peserta')
@section('content')
<div class="card p-4 mb-4">
  <h2 class="h5 fw-bold mb-1">Unggah Foto Massal</h2>
  <p class="small text-secondary">Pilih banyak file sekaligus (misalnya seluruh isi folder <b>FOTO PESERTA PLP II</b>). Sistem mencocokkan otomatis berdasarkan <b>NPM</b> di nama file, atau <b>nama mahasiswa</b> (format unggahan Google Form "Nama - Pengunggah.jpg"). Foto diperkecil otomatis agar ringan saat dicetak.</p>
  <div class="d-flex flex-wrap gap-2 align-items-center">
    <input class="form-control" style="max-width:420px" type="file" id="fileFoto" accept="image/*" multiple>
    <div class="form-check"><input class="form-check-input" type="checkbox" id="timpa"><label class="form-check-label small" for="timpa">Ganti foto yang sudah ada</label></div>
    <button class="btn btn-primary" id="btnUnggah" disabled><i class="bi bi-cloud-upload"></i> Unggah &amp; Cocokkan</button>
  </div>
  <div class="progress mt-3 d-none" id="prog" style="height:8px"><div class="progress-bar" id="progBar" style="width:0%"></div></div>
  <div class="small mt-2" id="ringkas"></div>
  <details class="mt-2 d-none" id="detTidak"><summary class="small text-danger">File yang tidak cocok / dilewati</summary><ul class="small mb-0" id="daftarTidak"></ul></details>
</div>

<div class="card p-3">
  <div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="h6 fw-bold mb-0">Peserta Terverifikasi</h2>
    <span class="small text-secondary">{{ $adaFoto }} dari {{ $peserta->count() }} sudah memiliki foto</span>
  </div>
  <div class="row g-2">
  @forelse($peserta as $p)
    <div class="col-6 col-md-4 col-xl-2">
      <div class="border rounded p-2 h-100 text-center {{ $p->foto_path ? '' : 'bg-light' }}">
        @if($p->foto_path)
          <img src="{{ route('admin.foto.tampil', $p) }}?v={{ md5($p->foto_path) }}" alt="Foto {{ $p->nama }}" style="width:90px;height:118px;object-fit:cover" class="rounded mb-1" loading="lazy">
        @else
          <div class="d-grid mx-auto mb-1 rounded border text-secondary small" style="width:90px;height:118px;place-items:center">Belum ada</div>
        @endif
        <div class="small fw-semibold text-truncate" title="{{ $p->nama }}">{{ $p->nama }}</div>
        <div class="small text-secondary">{{ $p->nim }}</div>
        <form method="POST" action="{{ route('admin.foto.unggah', $p) }}" enctype="multipart/form-data" class="mt-1">
          @csrf
          <label class="btn btn-sm btn-outline-primary w-100 mb-0">{{ $p->foto_path ? 'Ganti' : 'Unggah' }}
            <input type="file" name="foto" accept="image/*" class="d-none" onchange="this.form.submit()"></label>
        </form>
      </div>
    </div>
  @empty
    <p class="text-secondary small">Belum ada peserta terverifikasi.</p>
  @endforelse
  </div>
</div>
@endsection

@push('scripts')
<script>
{
  const input = document.getElementById('fileFoto'), btn = document.getElementById('btnUnggah');
  input.addEventListener('change', () => { btn.disabled = !input.files.length; btn.innerText = 'Unggah & Cocokkan (' + input.files.length + ' file)'; });
  btn.addEventListener('click', async () => {
    const files = [...input.files]; if (!files.length) return;
    btn.disabled = true; input.disabled = true;
    const prog = document.getElementById('prog'), bar = document.getElementById('progBar'), ringkas = document.getElementById('ringkas');
    const tidak = document.getElementById('daftarTidak'); tidak.innerHTML = '';
    prog.classList.remove('d-none');
    let ok = 0, gagal = 0;
    const token = document.querySelector('meta[name="csrf-token"]').content;
    for (let i = 0; i < files.length; i++) {
      const fd = new FormData(); fd.append('foto', files[i]); fd.append('_token', token);
      if (document.getElementById('timpa').checked) fd.append('timpa', '1');
      try {
        const r = await fetch(@js(route('admin.foto.massal')), { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } });
        const j = await r.json();
        if (r.ok && j.ok) { ok++; } else { gagal++; const li = document.createElement('li'); li.textContent = files[i].name + ' — ' + (j.pesan || j.message || 'gagal'); tidak.appendChild(li); }
      } catch (e) { gagal++; const li = document.createElement('li'); li.textContent = files[i].name + ' — gagal diunggah'; tidak.appendChild(li); }
      bar.style.width = Math.round((i + 1) / files.length * 100) + '%';
      ringkas.textContent = 'Diproses ' + (i + 1) + ' dari ' + files.length + ' · cocok & tersimpan: ' + ok + ' · tidak cocok/dilewati: ' + gagal;
    }
    document.getElementById('detTidak').classList.toggle('d-none', gagal === 0);
    ringkas.innerHTML += ' · <a href="">Muat ulang halaman</a> untuk melihat foto.';
  });
}
</script>
@endpush
