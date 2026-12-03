<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Sistem PLP-II') · UPT PPL FKIP Unkhair</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--plp-blue:#1f7fc9;--plp-mag:#d6246e}
body{font-family:"Plus Jakarta Sans",system-ui,sans-serif;background:#eef5fc;min-height:100vh}
.topbar{background:linear-gradient(120deg,#2f8fd6,#62b0f7);color:#fff}
.topbar .brand{font-weight:800;color:#fff;text-decoration:none}
.topbar .brand b{color:#fff;background:var(--plp-mag);border-radius:6px;padding:0 6px;margin-left:4px}
.side .nav-link{color:#1d3d5c;border-radius:12px;padding:.6rem .9rem;font-weight:600}
.side .nav-link.active,.side .nav-link:hover{background:#fff;color:var(--plp-blue);box-shadow:0 4px 14px rgba(31,127,201,.12)}
.side .nav-link i{color:var(--plp-mag);margin-right:.5rem}
.card{border:0;border-radius:18px;box-shadow:0 8px 24px rgba(20,60,110,.08)}
.stat .ico{width:48px;height:48px;border-radius:50%;display:grid;place-items:center;background:rgba(214,36,110,.1);color:var(--plp-mag);font-size:1.3rem}
.stat .num{font-size:1.9rem;font-weight:800;line-height:1}
.btn-primary{background:var(--plp-blue);border-color:var(--plp-blue)}
.table th{font-size:.8rem;color:#5b7690;font-weight:600;white-space:nowrap}
.badge-menunggu,.badge-diunggah{background:#fff3cd;color:#8a6100}
.badge-terverifikasi,.badge-diterima{background:#d1f2e1;color:#11603a}
.badge-ditolak,.badge-revisi{background:#fde0e6;color:#9b1239}
</style>
@stack('head')
</head>
<body>
<nav class="topbar py-2 px-3 d-flex align-items-center gap-2">
  <button class="btn btn-sm btn-outline-light d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#menu" aria-label="Menu"><i class="bi bi-list"></i></button>
  <a class="brand me-auto" href="{{ route('portal') }}">Sistem<b>PLP-II</b></a>
  <span class="small d-none d-sm-inline">{{ auth()->user()->name }} · {{ auth()->user()->isAdmin() ? 'Admin' : 'Peserta' }}</span>
  <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-sm btn-light"><i class="bi bi-box-arrow-right"></i> Keluar</button></form>
</nav>
<div class="container-fluid">
 <div class="row">
  <aside class="col-lg-2 py-3">
   <div class="offcanvas-lg offcanvas-start side" id="menu" tabindex="-1">
    <div class="offcanvas-header"><b>Menu</b><button class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#menu"></button></div>
    <nav class="nav flex-column gap-1 p-2 p-lg-0">
    @if(auth()->user()->isAdmin())
      <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2"></i>Dasbor</a>
      <a class="nav-link {{ request()->routeIs('admin.peserta.*') && ! request()->routeIs('admin.peserta.akun') ? 'active' : '' }}" href="{{ route('admin.peserta.index') }}"><i class="bi bi-people"></i>Peserta</a>
      <a class="nav-link {{ request()->routeIs('admin.peserta.akun') ? 'active' : '' }}" href="{{ route('admin.peserta.akun') }}"><i class="bi bi-person-lock"></i>Akun Peserta</a>
      <a class="nav-link {{ request()->routeIs('admin.pembagian.*') ? 'active' : '' }}" href="{{ route('admin.pembagian.index') }}"><i class="bi bi-diagram-3"></i>Pembagian Lokasi</a>
      <a class="nav-link {{ request()->routeIs('admin.foto.*') ? 'active' : '' }}" href="{{ route('admin.foto.index') }}"><i class="bi bi-person-square"></i>Pas Foto Peserta</a>
      <a class="nav-link" href="{{ route('admin.dokumen.index') }}" target="_blank"><i class="bi bi-printer"></i>Dokumen Sekolah</a>
      <a class="nav-link {{ request()->routeIs('admin.berkas.*') ? 'active' : '' }}" href="{{ route('admin.berkas.index') }}"><i class="bi bi-folder2-open"></i>Berkas Peserta</a>
      <a class="nav-link {{ request()->routeIs('admin.konten-portal') ? 'active' : '' }}" href="{{ route('admin.konten-portal') }}"><i class="bi bi-window"></i>Konten Portal</a>
      <a class="nav-link {{ request()->routeIs('admin.sekolah.*') ? 'active' : '' }}" href="{{ route('admin.sekolah.index') }}"><i class="bi bi-building"></i>Sekolah Mitra</a>
      <a class="nav-link {{ request()->routeIs('admin.pembimbing.*') ? 'active' : '' }}" href="{{ route('admin.pembimbing.index') }}"><i class="bi bi-person-badge"></i>DPL &amp; Guru Pamong</a>
      <a class="nav-link {{ request()->routeIs('admin.sertifikat-pembimbing.*') ? 'active' : '' }}" href="{{ route('admin.sertifikat-pembimbing.index') }}"><i class="bi bi-award"></i>Sertifikat Pembimbing</a>
      <a class="nav-link {{ request()->routeIs('admin.pemeliharaan*') ? 'active' : '' }}" href="{{ route('admin.pemeliharaan') }}"><i class="bi bi-tools"></i>Pemeliharaan Sistem</a>
    @else
      <a class="nav-link {{ request()->routeIs('peserta.dashboard') ? 'active' : '' }}" href="{{ route('peserta.dashboard') }}"><i class="bi bi-geo-alt"></i>Status &amp; Penempatan</a>
      <a class="nav-link {{ request()->routeIs('peserta.berkas') ? 'active' : '' }}" href="{{ route('peserta.berkas') }}"><i class="bi bi-cloud-upload"></i>Berkas &amp; Logbook</a>
      <a class="nav-link {{ request()->routeIs('peserta.sertifikat') ? 'active' : '' }}" href="{{ route('peserta.sertifikat') }}"><i class="bi bi-award"></i>Sertifikat</a>
      <a class="nav-link {{ request()->routeIs('peserta.profil') ? 'active' : '' }}" href="{{ route('peserta.profil') }}"><i class="bi bi-person"></i>Profil</a>
    @endif
      <a class="nav-link {{ request()->routeIs('password.*') ? 'active' : '' }}" href="{{ route('password.edit') }}"><i class="bi bi-key"></i>Ganti Kata Sandi</a>
    </nav>
   </div>
  </aside>
  <main class="col-lg-10 py-4 px-lg-4">
    <h1 class="h3 fw-bold mb-3">@yield('title')</h1>
    @foreach(['success' => 'success', 'warning' => 'warning'] as $k => $c)
      @if(session($k))<div class="alert alert-{{ $c }}">{{ session($k) }}</div>@endif
    @endforeach
    @if($errors->any())
      <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @yield('content')
  </main>
 </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
