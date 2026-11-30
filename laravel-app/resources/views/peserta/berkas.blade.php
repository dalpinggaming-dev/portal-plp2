@extends('layouts.app')
@section('title', 'Berkas & Logbook')
@section('content')
<div class="row g-4">
  <div class="col-xl-4">
    <div class="card p-4">
      <h2 class="h5 fw-bold">Unggah Berkas</h2>
      <form method="POST" action="{{ route('peserta.berkas.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="mb-3"><label class="form-label" for="jenis">Jenis berkas</label>
          <select class="form-select" id="jenis" name="jenis" required>
            @foreach(\App\Models\Berkas::JENIS as $k => $v)<option value="{{ $k }}" @selected(old('jenis') === $k)>{{ $v }}</option>@endforeach
          </select></div>
        <div class="mb-3"><label class="form-label" for="judul">Judul / keterangan</label>
          <input class="form-control" id="judul" name="judul" value="{{ old('judul') }}" placeholder="mis. Logbook Minggu ke-1" required maxlength="150"></div>
        <div class="mb-3"><label class="form-label" for="file">File</label>
          <input class="form-control" type="file" id="file" name="file" required accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
          <div class="form-text">PDF, Word, atau gambar. Maksimal {{ round(config('plp.max_upload_kb') / 1024) }} MB.</div></div>
        <button class="btn btn-primary w-100"><i class="bi bi-cloud-upload"></i> Unggah</button>
      </form>
    </div>
  </div>
  <div class="col-xl-8">
    <div class="card p-4">
      <h2 class="h5 fw-bold">Berkas Saya</h2>
      <div class="table-responsive">
      <table class="table align-middle">
        <thead><tr><th>Tanggal</th><th>Jenis</th><th>Judul</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse($daftar as $b)
          <tr>
            <td class="text-nowrap">{{ $b->created_at->format('d/m/Y') }}</td>
            <td>{{ \App\Models\Berkas::JENIS[$b->jenis] }}</td>
            <td>{{ $b->judul }}@if($b->catatan)<div class="small text-danger">Catatan: {{ $b->catatan }}</div>@endif</td>
            <td><span class="badge badge-{{ $b->status }}">{{ \App\Models\Berkas::STATUS[$b->status] }}</span></td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-primary" href="{{ route('peserta.berkas.unduh', $b) }}" title="Unduh"><i class="bi bi-download"></i></a>
              @if($b->status !== 'diterima')
              <form class="d-inline" method="POST" action="{{ route('peserta.berkas.hapus', $b) }}" onsubmit="return confirm('Hapus berkas ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button></form>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="text-secondary">Belum ada berkas yang diunggah.</td></tr>
        @endforelse
        </tbody>
      </table>
      </div>
    </div>
  </div>
</div>
@endsection
