@extends('layouts.app')
@section('title', 'Berkas Peserta')
@section('content')
<div class="card p-3 mb-3">
  <form class="d-flex flex-wrap gap-2" method="GET">
    <select class="form-select" style="max-width:200px" name="jenis"><option value="">Semua jenis</option>
      @foreach(\App\Models\Berkas::JENIS as $k => $v)<option value="{{ $k }}" @selected(request('jenis') === $k)>{{ $v }}</option>@endforeach</select>
    <select class="form-select" style="max-width:200px" name="status"><option value="">Semua status</option>
      @foreach(\App\Models\Berkas::STATUS as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
    <button class="btn btn-primary">Tampilkan</button>
  </form>
</div>
<div class="card p-3">
  @include('admin.berkas._tabel', ['daftar' => $daftar, 'tampilPeserta' => true])
  {{ $daftar->links('pagination::bootstrap-5') }}
</div>
@endsection
