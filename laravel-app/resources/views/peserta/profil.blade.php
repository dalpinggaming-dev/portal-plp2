@extends('layouts.app')
@section('title', 'Profil Peserta')
@section('content')
<div class="card p-4" style="max-width:640px">
  <dl class="row">
    <dt class="col-sm-4">Nama</dt><dd class="col-sm-8">{{ $peserta->nama }}</dd>
    <dt class="col-sm-4">NIM/NPM</dt><dd class="col-sm-8">{{ $peserta->nim }}</dd>
    <dt class="col-sm-4">Email</dt><dd class="col-sm-8">{{ $peserta->email }}</dd>
    <dt class="col-sm-4">Program studi</dt><dd class="col-sm-8">{{ $peserta->prodi ?? '—' }}</dd>
  </dl>
  <p class="small text-secondary">Perubahan nama, NIM, email, atau program studi diajukan kepada admin UPT PPL.</p>
  <form method="POST" action="{{ route('peserta.profil.update') }}">
    @csrf @method('PUT')
    <div class="mb-3"><label class="form-label" for="no_hp">Nomor HP / WhatsApp</label>
      <input class="form-control" id="no_hp" name="no_hp" value="{{ old('no_hp', $peserta->no_hp) }}" inputmode="tel"></div>
    <div class="mb-3"><label class="form-label" for="jenis_kelamin">Jenis kelamin</label>
      <select class="form-select" id="jenis_kelamin" name="jenis_kelamin"><option value="">— Pilih —</option>
        @foreach(\App\Models\Peserta::JENIS_KELAMIN as $jk)<option @selected(old('jenis_kelamin', $peserta->jenis_kelamin) === $jk)>{{ $jk }}</option>@endforeach
      </select></div>
    <div class="row g-3 mb-3">
      <div class="col-6"><label class="form-label" for="semester">Semester</label>
        <input class="form-control" type="number" min="1" max="14" id="semester" name="semester" value="{{ old('semester', $peserta->semester) }}"></div>
      <div class="col-6"><label class="form-label" for="ipk">IPK</label>
        <input class="form-control" id="ipk" name="ipk" inputmode="decimal" placeholder="contoh 3,45" value="{{ old('ipk', $peserta->ipk ? str_replace('.', ',', $peserta->ipk) : '') }}"></div>
    </div>
    <button class="btn btn-primary">Simpan Profil</button>
  </form>
</div>
@endsection
