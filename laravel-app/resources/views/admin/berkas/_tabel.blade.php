<div class="table-responsive"><table class="table align-middle">
  <thead><tr><th>Tanggal</th>@if($tampilPeserta)<th>Peserta</th>@endif<th>Jenis</th><th>Judul</th><th>Status &amp; catatan</th><th></th></tr></thead>
  <tbody>
  @forelse($daftar as $b)
    <tr>
      <td class="text-nowrap small">{{ $b->created_at->format('d/m/Y H:i') }}</td>
      @if($tampilPeserta)<td><a href="{{ route('admin.peserta.show', $b->peserta) }}">{{ $b->peserta->nama }}</a><div class="small text-secondary">{{ $b->peserta->nim }}</div></td>@endif
      <td class="small">{{ \App\Models\Berkas::JENIS[$b->jenis] }}</td>
      <td>{{ $b->judul }}<div class="small text-secondary">{{ $b->nama_asli }} · {{ number_format($b->ukuran / 1024, 0, ',', '.') }} KB</div></td>
      <td style="min-width:240px">
        <form method="POST" action="{{ route('admin.berkas.update', $b) }}" class="d-flex flex-wrap gap-1">
          @csrf @method('PUT')
          <select name="status" class="form-select form-select-sm" style="max-width:140px">
            @foreach(\App\Models\Berkas::STATUS as $k => $v)<option value="{{ $k }}" @selected($b->status === $k)>{{ $v }}</option>@endforeach
          </select>
          <input name="catatan" class="form-control form-control-sm" style="max-width:160px" value="{{ $b->catatan }}" placeholder="Catatan">
          <button class="btn btn-sm btn-primary">Simpan</button>
        </form>
      </td>
      <td><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.berkas.unduh', $b) }}" title="Unduh"><i class="bi bi-download"></i></a></td>
    </tr>
  @empty
    <tr><td colspan="6" class="text-secondary">Belum ada berkas.</td></tr>
  @endforelse
  </tbody>
</table></div>
