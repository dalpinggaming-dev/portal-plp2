@extends('layouts.app')
@section('title', 'Data Peserta PLP-II')
@section('content')
@if(session('gagal_impor'))
  <div class="alert alert-warning"><b>Baris yang tidak diimpor:</b><ul class="mb-0">@foreach(session('gagal_impor') as $g)<li>{{ $g }}</li>@endforeach</ul></div>
@endif
<div class="card p-3 mb-3">
  <div class="row g-2 align-items-end">
    <form class="col-lg-7 d-flex flex-wrap gap-2" method="GET">
      <input class="form-control" style="max-width:280px" name="q" value="{{ request('q') }}" placeholder="Cari nama, NIM, email, prodi">
      <select class="form-select" style="max-width:200px" name="status">
        <option value="">Semua status</option>
        @foreach(\App\Models\Peserta::STATUS as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
      </select>
      <button class="btn btn-primary">Tampilkan</button>
    </form>
    <form class="col-lg-5 d-flex gap-2" method="POST" action="{{ route('admin.peserta.impor') }}" enctype="multipart/form-data">
      @csrf
      <input class="form-control" type="file" name="berkas_impor" accept=".xlsx,.csv" required aria-label="File Excel atau CSV jawaban Google Form">
      <button class="btn btn-outline-primary text-nowrap"><i class="bi bi-upload"></i> Impor Data</button>
    </form>
  </div>
  <div class="form-text">Impor data pendaftar: file <b>Excel (.xlsx)</b> atau <b>CSV</b> dari jawaban Google Form (Spreadsheet → File → Download). Kolom wajib: <b>email</b>, <b>NIM/NPM</b>, dan <b>nama</b>. Kolom lain (prodi, nomor kontak, sekolah pilihan, tautan berkas) ikut tersimpan. Data yang sudah ada (NIM/email sama) diperbarui, bukan diduplikasi.</div>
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
