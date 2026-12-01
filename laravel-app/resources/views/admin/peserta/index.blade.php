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
<div class="card p-3">
  <div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Nama</th><th>NIM/NPM</th><th>L/P</th><th>Prodi</th><th>Smt</th><th>IPK</th><th>Sekolah Mitra</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse($daftar as $p)
      <tr>
        <td class="fw-semibold">{{ $p->nama }}<div class="small text-secondary fw-normal">{{ $p->email }}</div></td><td>{{ $p->nim }}</td>
        <td>{{ ['Laki-laki' => 'L', 'Perempuan' => 'P'][$p->jenis_kelamin] ?? '—' }}</td><td class="small">{{ $p->prodi }}</td>
        <td>{{ $p->semester ?? '—' }}</td><td>{{ $p->ipk ? str_replace('.', ',', $p->ipk) : '—' }}</td>
        <td class="small">{{ $p->sekolahMitra->nama ?? '—' }}</td>
        <td><span class="badge badge-{{ $p->status }}">{{ $p->statusLabel() }}</span></td>
        <td><a class="btn btn-sm btn-primary" href="{{ route('admin.peserta.show', $p) }}">Detail</a></td>
      </tr>
    @empty
      <tr><td colspan="9" class="text-secondary">Tidak ada data.</td></tr>
    @endforelse
    </tbody></table></div>
  {{ $daftar->links('pagination::bootstrap-5') }}
</div>
@endsection
