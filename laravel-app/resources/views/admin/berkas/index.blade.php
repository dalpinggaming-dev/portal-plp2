@extends('layouts.app')
@section('title', 'Berkas Peserta')
@section('content')
<div class="card p-3 mb-3">
  <form class="d-flex flex-wrap gap-2" method="GET">
    <input class="form-control" style="max-width:220px" name="q" value="{{ request('q') }}" placeholder="Cari nama/NIM peserta">
    <select class="form-select" style="max-width:240px" name="prodi" onchange="this.form.submit()"><option value="">Semua prodi</option>@foreach($daftarProdi as $pr)<option @selected(request('prodi') === $pr)>{{ $pr }}</option>@endforeach</select>
    <select class="form-select" style="max-width:240px" name="sekolah" onchange="this.form.submit()"><option value="">Semua sekolah</option>@foreach($daftarSekolah as $sk)<option value="{{ $sk->id }}" @selected(request('sekolah') == $sk->id)>{{ $sk->nama }}</option>@endforeach</select>
    <select class="form-select" style="max-width:200px" name="jenis" onchange="this.form.submit()"><option value="">Semua jenis</option>
      @foreach(\App\Models\Berkas::JENIS as $k => $v)<option value="{{ $k }}" @selected(request('jenis') === $k)>{{ $v }}</option>@endforeach</select>
    <select class="form-select" style="max-width:200px" name="status" onchange="this.form.submit()"><option value="">Semua status</option>
      @foreach(\App\Models\Berkas::STATUS as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
    <button class="btn btn-primary">Cari</button>
    @if(request()->hasAny(['q', 'prodi', 'sekolah', 'jenis', 'status']))<a class="btn btn-link" href="{{ route('admin.berkas.index') }}">Hapus filter</a>@endif
    <span class="small text-secondary ms-auto align-self-center">Ditemukan <b>{{ $daftar->total() }}</b> berkas</span>
  </form>
</div>
<div class="card p-3">
  @include('admin.berkas._tabel', ['daftar' => $daftar, 'tampilPeserta' => true])
  {{ $daftar->links('pagination::bootstrap-5') }}
</div>
@endsection
