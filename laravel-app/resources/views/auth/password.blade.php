@extends('layouts.app')
@section('title', 'Ganti Kata Sandi')
@section('content')
<div class="card p-4" style="max-width:520px">
  <p class="small text-secondary">Akun yang sedang masuk: <b>{{ auth()->user()->name }}</b> ({{ auth()->user()->email }}). Jika ini bukan akun Anda, klik <b>Keluar</b> terlebih dahulu.</p>
  <form method="POST" action="{{ route('password.update') }}">
    @csrf @method('PUT')
    <div class="mb-3"><label class="form-label" for="sandi_lama">Kata sandi lama / awal</label>
      <input class="form-control" type="password" id="sandi_lama" name="sandi_lama" required autocomplete="current-password"></div>
    <div class="mb-3"><label class="form-label" for="password">Kata sandi baru</label>
      <input class="form-control" type="password" id="password" name="password" required autocomplete="new-password">
      <div class="form-text">Minimal 8 karakter, berisi huruf dan angka.</div></div>
    <div class="mb-3"><label class="form-label" for="password_confirmation">Ulangi kata sandi baru</label>
      <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></div>
    <button class="btn btn-primary">Simpan Kata Sandi</button>
  </form>
</div>
@endsection
