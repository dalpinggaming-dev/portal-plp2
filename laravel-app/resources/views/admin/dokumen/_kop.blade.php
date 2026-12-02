<div class="kop">
  @if($logo)<img src="{{ $logo }}" alt="Logo">@else<div class="logo-kosong no-print">Logo<br>(atur di<br>pengaturan)</div>@endif
  <div class="teks">
    <div class="k1">{{ $atur['kop_1'] }}</div>
    <div class="k2">{{ $atur['kop_2'] }}</div>
    <div class="k3">{{ $baris3 }}</div>
    <div class="k4">TAHUN AKADEMIK {{ $atur['tahun_akademik'] }}</div>
    <div class="al">{{ $atur['kop_alamat'] }}</div>
  </div>
</div>
