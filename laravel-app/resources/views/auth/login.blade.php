<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk · Sistem PLP-II</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
body{font-family:"Plus Jakarta Sans",sans-serif;min-height:100vh;display:grid;place-items:center;padding:24px;
background:radial-gradient(rgba(255,255,255,.45) 1.3px,transparent 1.5px) 0 0/14px 14px,linear-gradient(160deg,#2f8fd6,#62b0f7)}
.box{width:100%;max-width:420px;background:rgba(255,255,255,.94);border-radius:26px;padding:34px;box-shadow:0 24px 60px rgba(10,50,100,.3)}
.emb{width:96px;height:96px;border-radius:50%;margin:-82px auto 14px;background:#fff;border:3px solid #d6246e;display:grid;place-items:center;box-shadow:0 10px 30px rgba(10,50,100,.25)}
h1{font-size:1.5rem;font-weight:800;color:#143352}
.btn-primary{background:#1f7fc9;border:0;height:48px;border-radius:24px;font-weight:700}
.form-control{height:48px;border-radius:14px}
</style>
</head>
<body>
<div class="box mt-5">
  <div class="emb"><svg viewBox="0 0 200 200" width="70"><circle cx="100" cy="46" r="13" fill="#d6246e"/><path d="M100 66V132" stroke="#9aa9b8" stroke-width="7" stroke-linecap="round"/><path d="M30 92Q65 78 100 96Q135 78 170 92V138Q135 124 100 142Q65 124 30 138Z" fill="#2a9ad8"/><text x="100" y="182" text-anchor="middle" font-family="Plus Jakarta Sans,sans-serif" font-weight="800" font-size="34" fill="#1f7fc9">PLP<tspan fill="#d6246e">-II</tspan></text></svg></div>
  <h1 class="text-center mb-1">Masuk Sistem PLP-II</h1>
  <p class="text-center text-secondary small mb-4">UPT PPL FKIP Universitas Khairun</p>
  @if(session('success'))<div class="alert alert-success py-2">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
  <form method="POST" action="{{ route('login') }}">
    @csrf
    <div class="mb-3"><label class="form-label fw-semibold" for="email">Email</label>
      <input class="form-control" type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></div>
    <div class="mb-3"><label class="form-label fw-semibold" for="password">Kata sandi</label>
      <input class="form-control" type="password" id="password" name="password" required autocomplete="current-password"></div>
    <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="ingat" id="ingat"><label class="form-check-label" for="ingat">Ingat saya</label></div>
    <button class="btn btn-primary w-100">Masuk</button>
  </form>
  <p class="small text-secondary mt-4 mb-0">Peserta: akun aktif setelah pendaftaran melalui Formulir PLP-II diverifikasi UPT PPL. Lupa kata sandi? Hubungi admin UPT PPL untuk reset.</p>
  <p class="text-center mt-3 mb-0"><a href="{{ config('plp.portal_url') }}" class="small">← Kembali ke Portal PLP-II</a></p>
</div>
</body>
</html>
