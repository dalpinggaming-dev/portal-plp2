@extends('layouts.app')
@section('title', 'Pemeliharaan Sistem')
@section('content')
@if(session('keluaran'))
  <details class="mb-3"><summary class="small text-secondary">Rincian proses</summary>
    <pre class="small bg-light border rounded p-2 mb-0" style="white-space:pre-wrap">{{ session('keluaran') }}</pre>
  </details>
@endif

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card p-4 h-100">
      <h2 class="h5 fw-bold"><i class="bi bi-arrow-clockwise text-primary"></i> Bersihkan Cache &amp; Optimalkan</h2>
      <p class="small text-secondary">Lakukan setiap kali selesai mengunggah file pembaruan atau mengubah file <code>.env</code> di hosting. Cache lama dibersihkan lalu disusun ulang agar halaman terbuka lebih cepat. Aman: data peserta, akun, dan berkas tidak terhapus.</p>
      <form method="POST" action="{{ route('admin.pemeliharaan.cache') }}">
        @csrf
        <button class="btn btn-primary"><i class="bi bi-stars"></i> Bersihkan Cache Sekarang</button>
      </form>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card p-4 h-100">
      <h2 class="h5 fw-bold"><i class="bi bi-database-gear text-primary"></i> Pembaruan Database (Migrasi)</h2>
      @if($migrasi['galat'])
        <div class="alert alert-warning small mb-0">{{ $migrasi['galat'] }}</div>
      @elseif(empty($migrasi['tertunda']))
        <div class="alert alert-success small mb-0"><i class="bi bi-check-circle"></i> Database sudah mutakhir ({{ $migrasi['jumlah'] }} migrasi terpasang). Tidak ada yang perlu dijalankan.</div>
      @else
        <p class="small mb-2">Ada <strong>{{ count($migrasi['tertunda']) }}</strong> pembaruan database yang belum dijalankan:</p>
        <ul class="small mb-3">@foreach($migrasi['tertunda'] as $m)<li><code>{{ $m }}</code></li>@endforeach</ul>
        <form method="POST" action="{{ route('admin.pemeliharaan.migrasi') }}" onsubmit="return confirm('Jalankan pembaruan database sekarang?')">
          @csrf
          <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="sudah_backup" value="1" id="sudah_backup">
            <label class="form-check-label small" for="sudah_backup">Saya sudah mencadangkan database (phpMyAdmin → Ekspor) sebelum menjalankan pembaruan ini.</label>
          </div>
          <button class="btn btn-warning"><i class="bi bi-play-circle"></i> Jalankan Pembaruan Database</button>
        </form>
      @endif
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card p-4 h-100">
      <h2 class="h5 fw-bold"><i class="bi bi-info-circle text-primary"></i> Informasi Server</h2>
      <table class="table table-sm small mb-0">
        @foreach($info as $k => $v)
          <tr><th class="text-secondary fw-semibold" style="width:42%">{{ $k }}</th><td>{{ $v }}</td></tr>
        @endforeach
      </table>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card p-4 h-100">
      <h2 class="h5 fw-bold"><i class="bi bi-folder-check text-primary"></i> Izin Tulis Folder</h2>
      <p class="small text-secondary">Semua folder di bawah harus bertanda ✓ agar login, unggah foto/berkas, dan cache berjalan.</p>
      <ul class="list-unstyled small mb-0">
        @foreach($folder as $nama => $ok)
          <li class="mb-1">{!! $ok ? '<span class="text-success fw-bold">✓</span>' : '<span class="text-danger fw-bold">✗</span>' !!} <code>{{ $nama }}</code>
            @unless($ok)<span class="text-danger">— folder belum ada atau tidak bisa ditulis</span>@endunless</li>
        @endforeach
      </ul>
    </div>
  </div>

  <div class="col-12">
    <div class="card p-4">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="h5 fw-bold mb-0"><i class="bi bi-bug text-primary"></i> Log Kesalahan Terakhir</h2>
        @if($log)
          <form method="POST" action="{{ route('admin.pemeliharaan.log') }}" onsubmit="return confirm('Kosongkan log kesalahan?')">
            @csrf
            <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-trash"></i> Kosongkan Log</button>
          </form>
        @endif
      </div>
      @if($log)
        <p class="small text-secondary">Bila ada halaman yang menampilkan "Server Error", salin beberapa baris terakhir di bawah ini untuk dianalisis.</p>
        <pre class="small bg-dark text-light rounded p-3 mb-0" style="max-height:360px;overflow:auto;white-space:pre-wrap">{{ $log }}</pre>
      @else
        <p class="small text-success mb-0"><i class="bi bi-check-circle"></i> Tidak ada catatan kesalahan.</p>
      @endif
    </div>
  </div>
</div>
@endsection
