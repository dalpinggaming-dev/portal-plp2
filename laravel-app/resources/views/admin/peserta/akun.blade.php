@extends('layouts.app')
@section('title', 'Akun Peserta')
@section('content')
@if(session('gagal_impor'))
  <div class="alert alert-warning"><b>Tidak berhasil diproses:</b><ul class="mb-0">@foreach(session('gagal_impor') as $g)<li>{{ $g }}</li>@endforeach</ul></div>
@endif
@php $baru = session('baru_diverifikasi', []); @endphp
<div class="card p-3 mb-3">
  <form class="d-flex flex-wrap gap-2" method="GET">
    <input class="form-control" style="max-width:320px" name="q" value="{{ request('q') }}" placeholder="Cari nama, NIM/NPM, email">
    <button class="btn btn-primary">Cari</button>
  </form>
  <div class="form-text">
    Kata sandi awal tampil selama peserta <b>belum menggantinya</b>. Setelah peserta mengganti kata sandi, kata sandinya tidak dapat dilihat siapa pun;
    jika peserta lupa, buka <b>Detail → Reset Kata Sandi</b> (bisa menentukan kata sandi sendiri).
  </div>
</div>
<div class="card p-3">
  <div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Nama</th><th>NIM/NPM</th><th>Email (login)</th><th>Kata sandi awal</th><th>Login terakhir</th><th></th></tr></thead>
    <tbody>
    @forelse($daftar as $p)
      @php $sandi = $p->user?->sandi_awal; @endphp
      <tr class="{{ in_array($p->id, $baru) ? 'table-success' : '' }}">
        <td class="fw-semibold">{{ $p->nama }}@if(in_array($p->id, $baru)) <span class="badge text-bg-success">Baru</span>@endif</td>
        <td>{{ $p->nim }}</td>
        <td class="small">{{ $p->email }}</td>
        <td>
          @if($sandi)
            <code class="fs-6">{{ $sandi }}</code>
          @elseif($p->user?->must_change_password)
            <span class="badge text-bg-warning">Tidak tersimpan — lakukan Reset</span>
          @elseif($p->user)
            <span class="badge text-bg-light border">Sudah diganti peserta</span>
          @else
            <span class="text-secondary small">Akun belum dibuat</span>
          @endif
        </td>
        <td class="small text-nowrap">{{ $p->user?->last_login_at?->format('d/m/Y H:i') ?? 'Belum pernah' }}</td>
        <td class="text-nowrap">
          @if($sandi)
            <button type="button" class="btn btn-sm btn-outline-primary" title="Salin info akun" onclick="navigator.clipboard.writeText(@js(\App\Services\AkunPesertaService::teksInfo($p, $sandi))).then(()=>this.innerHTML='<i class=&quot;bi bi-check2&quot;></i>')"><i class="bi bi-clipboard"></i></button>
            @if($wa = \App\Services\AkunPesertaService::tautanWa($p, $sandi))
              <a class="btn btn-sm btn-success" href="{{ $wa }}" target="_blank" rel="noopener" title="Kirim lewat WhatsApp"><i class="bi bi-whatsapp"></i></a>
            @endif
          @endif
          <a class="btn btn-sm btn-primary" href="{{ route('admin.peserta.show', $p) }}">Detail</a>
        </td>
      </tr>
    @empty
      <tr><td colspan="6" class="text-secondary">Belum ada peserta terverifikasi.</td></tr>
    @endforelse
    </tbody></table></div>
  {{ $daftar->links('pagination::bootstrap-5') }}
</div>
@endsection
