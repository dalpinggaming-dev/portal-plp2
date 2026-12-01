@extends('layouts.app')
@section('title', 'Akun Peserta')
@section('content')
@if(session('gagal_impor'))
  <div class="alert alert-warning"><b>Tidak berhasil diproses:</b><ul class="mb-0">@foreach(session('gagal_impor') as $g)<li>{{ $g }}</li>@endforeach</ul></div>
@endif
@php $baru = session('baru_diverifikasi', []); @endphp
<div class="card p-3 mb-3">
  <form class="d-flex flex-wrap gap-2" method="GET">
    <input class="form-control" style="max-width:320px" name="q" value="{{ request('q') }}" placeholder="Cari nama, NIM/NPM, email">
    <button class="btn btn-primary">Cari</button>
  </form>
  <div class="form-text">
    Kata sandi awal tampil selama peserta <b>belum menggantinya</b>. Setelah peserta mengganti kata sandi, kata sandinya tidak dapat dilihat siapa pun;
    jika peserta lupa, buka <b>Detail → Reset Kata Sandi</b> (bisa menentukan kata sandi sendiri).
  </div>
</div>
<div class="card p-3">
  <div class="d-flex flex-wrap align-items-center gap-2 mb-2 p-2 rounded bg-light">
    <span class="small"><b id="jmlPilih">0</b> dipilih</span>
    <button type="button" class="btn btn-sm btn-success" id="btnAntrian" disabled><i class="bi bi-whatsapp"></i> Kirim WA Berurutan</button>
    <button type="button" class="btn btn-sm btn-outline-primary" id="btnSalinSemua" disabled><i class="bi bi-clipboard"></i> Salin semua info terpilih</button>
    <button type="button" class="btn btn-sm btn-link text-secondary" id="btnPilihBelum">Pilih yang belum dikirim</button>
    <span class="small text-secondary">Hanya peserta yang kata sandi awalnya masih tersimpan yang bisa dipilih.</span>
  </div>

  <div id="panelAntrian" class="alert alert-success d-none">
    <div class="d-flex flex-wrap align-items-center gap-2">
      <div class="flex-grow-1">
        <div class="small">Pesan <b id="aqKe">1</b> dari <b id="aqTotal">0</b></div>
        <div class="fs-5 fw-bold" id="aqNama">—</div>
        <div class="small text-secondary" id="aqInfo"></div>
      </div>
      <button type="button" class="btn btn-success" id="aqBuka"><i class="bi bi-whatsapp"></i> Buka WhatsApp &amp; lanjut</button>
      <button type="button" class="btn btn-outline-secondary" id="aqLewati">Lewati</button>
      <button type="button" class="btn btn-outline-danger" id="aqStop">Selesai</button>
    </div>
    <div class="progress mt-2" style="height:6px"><div class="progress-bar bg-success" id="aqBar" style="width:0%"></div></div>
    <div class="small mt-2">Setelah WhatsApp terbuka, tekan <b>Kirim</b> di WhatsApp, lalu kembali ke tab ini untuk peserta berikutnya.</div>
  </div>

  <div class="table-responsive"><table class="table align-middle">
    <thead><tr><th style="width:36px"><input class="form-check-input" type="checkbox" id="pilihSemua" aria-label="Pilih semua"></th><th>Nama</th><th>NIM/NPM</th><th>Email (login)</th><th>Kata sandi awal</th><th>Login terakhir</th><th></th></tr></thead>
    <tbody>
    @forelse($daftar as $p)
      @php $sandi = $p->user?->sandi_awal; @endphp
      @php $waLink = $sandi ? \App\Services\AkunPesertaService::tautanWa($p, $sandi) : null; @endphp
      <tr class="{{ in_array($p->id, $baru) ? 'table-success' : '' }}" data-id="{{ $p->id }}">
        <td>@if($sandi)<input class="form-check-input pilih" type="checkbox" aria-label="Pilih {{ $p->nama }}"
             data-id="{{ $p->id }}" data-nama="{{ $p->nama }}" data-hp="{{ $p->no_hp }}" data-wa="{{ $waLink }}"
             data-teks="{{ \App\Services\AkunPesertaService::teksInfo($p, $sandi) }}">@endif</td>
        <td class="fw-semibold">{{ $p->nama }}@if(in_array($p->id, $baru)) <span class="badge text-bg-success">Baru</span>@endif
          <span class="badge text-bg-primary d-none tanda-terkirim">✓ Terkirim</span>
          @if($sandi && ! $waLink)<div class="small text-danger fw-normal">Nomor HP kosong, tidak bisa kirim WA</div>@endif</td>
        <td>{{ $p->nim }}</td>
        <td class="small">{{ $p->email }}</td>
        <td>
          @if($sandi)
            <code class="fs-6">{{ $sandi }}</code>
          @elseif($p->user?->must_change_password)
            <span class="badge text-bg-warning">Tidak tersimpan — lakukan Reset</span>
          @elseif($p->user)
            <span class="badge text-bg-light border">Sudah diganti peserta</span>
          @else
            <span class="text-secondary small">Akun belum dibuat</span>
          @endif
        </td>
        <td class="small text-nowrap">{{ $p->user?->last_login_at?->format('d/m/Y H:i') ?? 'Belum pernah' }}</td>
        <td class="text-nowrap">
          @if($sandi)
            <button type="button" class="btn btn-sm btn-outline-primary" title="Salin info akun" onclick="navigator.clipboard.writeText(@js(\App\Services\AkunPesertaService::teksInfo($p, $sandi))).then(()=>this.innerHTML='<i class=&quot;bi bi-check2&quot;></i>')"><i class="bi bi-clipboard"></i></button>
            @if($waLink)
              <a class="btn btn-sm btn-success kirim-satu" data-id="{{ $p->id }}" href="{{ $waLink }}" target="_blank" rel="noopener" title="Kirim lewat WhatsApp"><i class="bi bi-whatsapp"></i></a>
            @endif
          @endif
          <a class="btn btn-sm btn-primary" href="{{ route('admin.peserta.show', $p) }}">Detail</a>
        </td>
      </tr>
    @empty
      <tr><td colspan="7" class="text-secondary">Belum ada peserta terverifikasi.</td></tr>
    @endforelse
    </tbody></table></div>
  {{ $daftar->links('pagination::bootstrap-5') }}
</div>
@endsection

@push('scripts')
<script>
{
  const KUNCI = 'plp2_wa_terkirim';
  const muat = () => { try { return JSON.parse(localStorage.getItem(KUNCI) || '{}'); } catch (e) { return {}; } };
  const simpan = (d) => { try { localStorage.setItem(KUNCI, JSON.stringify(d)); } catch (e) {} };
  const tandai = (id) => { const d = muat(); d[id] = Date.now(); simpan(d); tampilkanTanda(); };
  const tampilkanTanda = () => {
    const d = muat();
    document.querySelectorAll('tr[data-id]').forEach(tr => tr.querySelector('.tanda-terkirim')?.classList.toggle('d-none', !d[tr.dataset.id]));
  };

  const semua = document.getElementById('pilihSemua');
  const kotak = () => [...document.querySelectorAll('.pilih')];
  const dipilih = () => kotak().filter(k => k.checked);
  const segarkan = () => {
    const n = dipilih().length;
    document.getElementById('jmlPilih').innerText = n;
    document.getElementById('btnAntrian').disabled = n === 0;
    document.getElementById('btnSalinSemua').disabled = n === 0;
    semua.checked = n > 0 && n === kotak().length;
    semua.indeterminate = n > 0 && n < kotak().length;
  };
  semua.addEventListener('change', () => { kotak().forEach(k => k.checked = semua.checked); segarkan(); });
  document.addEventListener('change', e => { if (e.target.classList.contains('pilih')) segarkan(); });
  document.getElementById('btnPilihBelum').addEventListener('click', () => {
    const d = muat(); kotak().forEach(k => k.checked = !d[k.dataset.id] && !!k.dataset.wa); segarkan();
  });
  document.querySelectorAll('.kirim-satu').forEach(a => a.addEventListener('click', () => tandai(a.dataset.id)));

  document.getElementById('btnSalinSemua').addEventListener('click', function () {
    const teks = dipilih().map(k => k.dataset.teks).join('\n\n----------\n\n');
    navigator.clipboard.writeText(teks).then(() => { this.innerText = 'Tersalin (' + dipilih().length + ')'; });
  });

  // Antrian kirim WA satu per satu
  let antrian = [], posisi = 0;
  const panel = document.getElementById('panelAntrian');
  const tampilAntrian = () => {
    if (posisi >= antrian.length) { panel.classList.add('d-none'); alertSelesai(); return; }
    const k = antrian[posisi];
    document.getElementById('aqKe').innerText = posisi + 1;
    document.getElementById('aqTotal').innerText = antrian.length;
    document.getElementById('aqNama').innerText = k.dataset.nama;
    document.getElementById('aqInfo').innerText = k.dataset.hp ? 'WA: ' + k.dataset.hp : '';
    document.getElementById('aqBar').style.width = Math.round(posisi / antrian.length * 100) + '%';
  };
  const alertSelesai = () => {
    const div = document.createElement('div');
    div.className = 'alert alert-info';
    div.textContent = 'Antrian WhatsApp selesai. Peserta yang sudah dibuka WhatsApp-nya ditandai "✓ Terkirim".';
    panel.after(div);
  };
  document.getElementById('btnAntrian').addEventListener('click', () => {
    antrian = dipilih().filter(k => k.dataset.wa);
    const tanpaNo = dipilih().length - antrian.length;
    if (!antrian.length) { return; }
    if (tanpaNo) { panel.dataset.catatan = tanpaNo; }
    posisi = 0; panel.classList.remove('d-none'); panel.scrollIntoView({behavior: 'smooth', block: 'center'}); tampilAntrian();
  });
  document.getElementById('aqBuka').addEventListener('click', () => {
    const k = antrian[posisi];
    window.open(k.dataset.wa, '_blank', 'noopener');
    tandai(k.dataset.id); k.checked = false; segarkan();
    posisi++; tampilAntrian();
  });
  document.getElementById('aqLewati').addEventListener('click', () => { posisi++; tampilAntrian(); });
  document.getElementById('aqStop').addEventListener('click', () => { panel.classList.add('d-none'); });

  tampilkanTanda();
  segarkan();
}
</script>
@endpush
