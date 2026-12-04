<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PLP-II · UPT PPL FKIP Universitas Khairun</title>
<meta name="description" content="Portal resmi Pengenalan Lapangan Persekolahan II (PLP-II) UPT PPL FKIP Universitas Khairun: pendaftaran, sekolah mitra, pengumuman, dan layanan peserta.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = { theme: { extend: {
  colors: { navy: { 950: '#0b1838', 900: '#13265a', 800: '#1b3375', 700: '#22408f' }, emas: { 400: '#f6c64a', 500: '#f0b90b', 600: '#d9a406' } },
  fontFamily: { sans: ['Poppins', 'system-ui', 'sans-serif'] },
} } };
</script>
<style>
  .kartu { box-shadow: 0 10px 30px rgba(11,24,56,.08); }
  .hero-lapis { background: linear-gradient(100deg, rgba(11,24,56,.95) 0%, rgba(19,38,90,.85) 45%, rgba(19,38,90,.35) 100%); }
  @media (prefers-reduced-motion: reduce) { [data-aos] { opacity: 1 !important; transform: none !important; } }
</style>
</head>
<body class="font-sans bg-slate-50 text-slate-800 antialiased">

{{-- ===== NAVBAR ===== --}}
<header class="fixed inset-x-0 top-0 z-40 transition-colors" id="navbar">
  <nav class="mx-auto max-w-7xl px-4 sm:px-6 h-16 flex items-center gap-3">
    <a href="{{ route('portal') }}" class="flex items-center gap-3 min-w-0">
      <img src="{{ asset('img/portal/logo-unkhair.png') }}" alt="Logo Universitas Khairun" class="h-10 w-10 rounded-full bg-white p-0.5 shrink-0">
      <span class="leading-tight min-w-0"><b class="block text-white text-sm sm:text-base">UPT PPL FKIP</b><span class="block text-white/70 text-xs truncate">Universitas Khairun · Ternate</span></span>
    </a>
    <div class="ml-auto hidden lg:flex items-center gap-1 text-sm">
      @foreach(['#alur' => 'Alur Pendaftaran', '#pengumuman' => 'Pengumuman', '#galeri' => 'Galeri', '#kontak' => 'Kontak'] as $h => $t)
        <a href="{{ $h }}" class="px-3 py-2 rounded-lg text-white/85 hover:text-white hover:bg-white/10">{{ $t }}</a>
      @endforeach
      <a href="{{ route('portal.layanan') }}#menu" class="px-3 py-2 rounded-lg text-white/85 hover:text-white hover:bg-white/10">Menu Layanan</a>
    </div>
    <a href="{{ route('login') }}" class="ml-auto lg:ml-2 inline-flex items-center gap-2 rounded-full bg-emas-500 hover:bg-emas-400 text-navy-950 font-semibold text-sm px-4 h-10">Masuk Akun</a>
    <button id="btnMenu" class="lg:hidden h-10 w-10 grid place-items-center rounded-lg text-white hover:bg-white/10" aria-label="Buka menu" aria-expanded="false">
      <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    </button>
  </nav>
  <div id="menuHp" class="lg:hidden hidden bg-navy-950/95 backdrop-blur px-4 pb-4">
    @foreach(['#alur' => 'Alur Pendaftaran', '#pengumuman' => 'Pengumuman', '#galeri' => 'Galeri', '#kontak' => 'Kontak'] as $h => $t)
      <a href="{{ $h }}" class="block px-3 py-3 rounded-lg text-white/90 hover:bg-white/10">{{ $t }}</a>
    @endforeach
    <a href="{{ route('portal.layanan') }}#menu" class="block px-3 py-3 rounded-lg text-white/90 hover:bg-white/10">Menu Layanan</a>
  </div>
</header>

{{-- ===== HERO ===== --}}
<section class="relative min-h-[88vh] flex items-center overflow-hidden">
  <img src="{{ asset('img/portal/hero.jpg') }}?v={{ @filemtime(public_path('img/portal/hero.jpg')) }}" alt="Mahasiswa PLP-II FKIP Universitas Khairun bersama dosen dan pimpinan UPT PPL" class="absolute inset-0 h-full w-full object-cover object-[50%_72%]">
  <div class="absolute inset-0 hero-lapis"></div>
  <div class="relative mx-auto max-w-7xl w-full px-4 sm:px-6 pt-28 pb-24">
    <p class="text-emas-400 font-semibold tracking-[.25em] text-xs sm:text-sm" data-aos="fade-up">{{ $data['semester'] }}</p>
    <h1 class="mt-3 text-white font-extrabold leading-[1.05] text-4xl sm:text-6xl lg:text-7xl max-w-3xl" data-aos="fade-up" data-aos-delay="80">
      Pengenalan Lapangan <span class="text-emas-500">Persekolahan II</span>
    </h1>
    <p class="mt-5 text-white/85 text-base sm:text-lg max-w-2xl" data-aos="fade-up" data-aos-delay="160">
      Portal resmi PLP-II Fakultas Keguruan dan Ilmu Pendidikan Universitas Khairun — pendaftaran, penempatan sekolah mitra, pembimbing, dan layanan peserta dalam satu tempat.
    </p>
    <div class="mt-8 flex flex-wrap gap-3" data-aos="fade-up" data-aos-delay="240">
      <a href="{{ $data['form'] }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-full bg-emas-500 hover:bg-emas-400 text-navy-950 font-semibold px-6 h-12 shadow-lg shadow-emas-500/30">
        Daftar PLP-II
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
      </a>
      <a href="{{ route('portal.layanan') }}#pendaftaran" class="inline-flex items-center rounded-full border border-white/40 text-white hover:bg-white/10 font-semibold px-6 h-12">Cek Status Pendaftaran</a>
      <a href="{{ route('portal.layanan') }}#menu" class="inline-flex items-center rounded-full text-white/90 hover:text-white underline-offset-4 hover:underline font-medium px-2 h-12">Menu Layanan →</a>
    </div>
  </div>
  <a href="#statistik" class="absolute bottom-6 left-1/2 -translate-x-1/2 text-white/70 hover:text-white" aria-label="Gulir ke bawah">
    <svg class="h-7 w-7 animate-bounce" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></svg>
  </a>
</section>

{{-- ===== STATISTIK (otomatis dari sistem) ===== --}}
<section id="statistik" class="relative -mt-14 z-10">
  <div class="mx-auto max-w-6xl px-4 sm:px-6">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
      @foreach($data['statistik'] as $i => $s)
        <div class="kartu rounded-2xl bg-white p-5 sm:p-6 border-t-4 {{ $i === 0 ? 'border-emas-500' : 'border-navy-800' }}" data-aos="fade-up" data-aos-delay="{{ $i * 70 }}">
          <div class="text-3xl sm:text-4xl font-extrabold text-navy-900 tabular-nums" data-hitung="{{ $s['angka'] }}">{{ $s['angka'] }}</div>
          <div class="mt-1 text-sm text-slate-500">{{ $s['label'] }}</div>
        </div>
      @endforeach
    </div>
    <p class="mt-3 text-xs text-slate-400 text-center">Angka diperbarui otomatis dari Sistem PLP-II.</p>
  </div>
</section>

{{-- ===== MENU LAYANAN (gaya lingkaran) ===== --}}
<section class="py-16 sm:py-20">
  <div class="mx-auto max-w-6xl px-4 sm:px-6 text-center">
    <h2 class="text-2xl sm:text-4xl font-bold text-navy-900" data-aos="fade-up">Menu Layanan PLP-II</h2>
    <p class="mt-2 text-slate-500" data-aos="fade-up">Pilih layanan yang Anda butuhkan.</p>
    <div class="mt-10 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-7 gap-5 justify-items-center">
      @foreach($data['layanan'] as $i => $m)
        <a href="{{ route('portal.layanan') }}#{{ $m['id'] }}" class="group flex flex-col items-center gap-3" data-aos="zoom-in" data-aos-delay="{{ $i * 50 }}">
          <span class="h-24 w-24 sm:h-28 sm:w-28 rounded-full bg-white border-4 {{ $i % 2 ? 'border-emas-500/50' : 'border-navy-800/30' }} grid place-items-center text-navy-800 kartu transition group-hover:-translate-y-1 group-hover:border-emas-500">
            <svg class="h-10 w-10" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">{!! $m['ikon'] !!}</svg>
          </span>
          <span class="text-sm font-semibold text-navy-900 leading-tight">{{ $m['judul'] }}</span>
        </a>
      @endforeach
    </div>
  </div>
</section>

{{-- ===== ALUR PENDAFTARAN ===== --}}
<section id="alur" class="py-16 sm:py-20 bg-navy-950 text-white relative overflow-hidden">
  <div class="absolute -right-32 -top-32 h-96 w-96 rounded-full bg-emas-500/10 blur-3xl"></div>
  <div class="relative mx-auto max-w-6xl px-4 sm:px-6">
    <p class="text-emas-400 font-semibold tracking-[.25em] text-xs">PANDUAN MAHASISWA</p>
    <h2 class="mt-2 text-3xl sm:text-5xl font-extrabold">Alur Pendaftaran <span class="text-emas-500">PLP-II</span></h2>
    <div class="mt-6 rounded-2xl bg-white/5 border border-white/10 p-5 flex gap-4" data-aos="fade-up">
      <span class="h-11 w-11 shrink-0 rounded-xl bg-emas-500 text-navy-950 grid place-items-center font-bold">✓</span>
      <p class="text-white/85 text-sm sm:text-base"><b class="text-white">Syarat utama:</b> mengontrak mata kuliah <b class="text-white">PLP-II di KRS</b> dan telah lulus PPL-I, SBM, Perencanaan Pengajaran, Telaah Kurikulum, dan Evaluasi Hasil Belajar dengan nilai minimal C.</p>
    </div>
    <ol class="mt-8 grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
      @foreach($data['alur'] as $i => $a)
        <li class="rounded-2xl bg-white/[.06] border border-white/10 p-6 hover:bg-white/10 transition" data-aos="fade-up" data-aos-delay="{{ ($i % 3) * 80 }}">
          <div class="flex items-center gap-3">
            <span class="h-11 w-11 rounded-full grid place-items-center font-bold {{ $i === 2 ? 'bg-emas-500 text-navy-950' : 'bg-white text-navy-900' }}">{{ $i + 1 }}</span>
            <h3 class="font-semibold text-lg">{{ $a[0] }}</h3>
          </div>
          <p class="mt-3 text-sm text-white/75">{{ $a[1] }}</p>
        </li>
      @endforeach
    </ol>
    <div class="mt-8 flex flex-wrap gap-3">
      <a href="{{ $data['form'] }}" target="_blank" rel="noopener" class="inline-flex items-center rounded-full bg-emas-500 hover:bg-emas-400 text-navy-950 font-semibold px-6 h-12">Buka Formulir Pendaftaran</a>
      <a href="{{ route('portal.layanan') }}#pendaftaran" class="inline-flex items-center rounded-full border border-white/30 hover:bg-white/10 font-semibold px-6 h-12">Lihat Infografis Lengkap</a>
    </div>
  </div>
</section>

{{-- ===== PENGUMUMAN & JADWAL ===== --}}
<section id="pengumuman" class="py-16 sm:py-20">
  <div class="mx-auto max-w-6xl px-4 sm:px-6 grid lg:grid-cols-5 gap-8">
    <div class="lg:col-span-3">
      <h2 class="text-2xl sm:text-3xl font-bold text-navy-900">Pengumuman Terbaru</h2>
      <div class="mt-6 space-y-4">
        @forelse($data['pengumuman'] as $p)
          <article class="kartu rounded-2xl bg-white p-6 border-l-4 border-emas-500" data-aos="fade-up">
            <time class="text-xs font-semibold text-emas-600">{{ $p[0] }}</time>
            <h3 class="mt-1 text-lg font-semibold text-navy-900">{{ $p[1] }}</h3>
            <p class="mt-1 text-sm text-slate-600 whitespace-pre-line">{{ $p[2] }}</p>
          </article>
        @empty
          <p class="rounded-2xl bg-white kartu p-6 text-slate-500">Belum ada pengumuman. Pantau halaman ini dan grup WhatsApp peserta.</p>
        @endforelse
      </div>
      @if($data['jumlahPengumuman'] > count($data['pengumuman']))
        <a href="{{ route('portal.layanan') }}#pengumuman" class="mt-4 inline-block text-navy-800 font-semibold hover:underline">Lihat semua pengumuman →</a>
      @endif
    </div>
    <div class="lg:col-span-2">
      <h2 class="text-2xl sm:text-3xl font-bold text-navy-900">Jadwal Kegiatan</h2>
      <ol class="mt-6 relative border-l-2 border-navy-800/20 ml-3 space-y-5">
        @forelse($data['jadwal'] as $j)
          <li class="ml-6" data-aos="fade-left">
            <span class="absolute -left-[9px] mt-1.5 h-4 w-4 rounded-full bg-emas-500 ring-4 ring-slate-50"></span>
            <time class="text-sm font-semibold text-navy-800">{{ $j[0] }}</time>
            <p class="text-slate-600 text-sm">{{ $j[1] }}</p>
          </li>
        @empty
          <li class="ml-6 text-slate-500 text-sm">Jadwal kegiatan belum diumumkan.</li>
        @endforelse
      </ol>
    </div>
  </div>
</section>

{{-- ===== GALERI ===== --}}
<section id="galeri" class="py-16 sm:py-20 bg-white">
  <div class="mx-auto max-w-7xl px-4 sm:px-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
      <div>
        <h2 class="text-2xl sm:text-4xl font-bold text-navy-900">Galeri Kegiatan</h2>
        <p class="mt-1 text-slate-500">Dokumentasi mahasiswa PLP-II di sekolah mitra.</p>
      </div>
    </div>
    <div class="mt-8 grid grid-cols-2 md:grid-cols-3 gap-3 sm:gap-4">
      @foreach($data['galeri'] as $i => $g)
        <button type="button" class="galeri-item group relative overflow-hidden rounded-2xl {{ $i === 0 ? 'md:col-span-2 md:row-span-2' : '' }} aspect-[4/3] {{ $i === 0 ? 'md:aspect-auto' : '' }}" data-src="{{ $g['url'] }}" data-judul="{{ $g['judul'] }}" data-aos="fade-up" data-aos-delay="{{ ($i % 3) * 60 }}">
          <img src="{{ $g['url'] }}" alt="{{ $g['judul'] }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
          <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-navy-950/85 to-transparent p-3 text-left text-white text-sm font-medium opacity-0 group-hover:opacity-100 transition">{{ $g['judul'] }}</span>
        </button>
      @endforeach
    </div>
  </div>
</section>

{{-- ===== AJAKAN ===== --}}
<section class="py-14 bg-gradient-to-r from-navy-900 to-navy-700">
  <div class="mx-auto max-w-5xl px-4 sm:px-6 flex flex-col md:flex-row items-center gap-6 text-center md:text-left">
    <div class="flex-1">
      <h2 class="text-2xl sm:text-3xl font-bold text-white">Sudah terdaftar sebagai peserta?</h2>
      <p class="mt-1 text-white/80">Masuk untuk melihat penempatan, mengunggah berkas & logbook, dan mengunduh sertifikat.</p>
    </div>
    <a href="{{ route('login') }}" class="inline-flex items-center rounded-full bg-emas-500 hover:bg-emas-400 text-navy-950 font-semibold px-7 h-12">Masuk Akun Peserta</a>
  </div>
</section>

{{-- ===== KONTAK / FOOTER ===== --}}
<footer id="kontak" class="bg-navy-950 text-white/80">
  <div class="mx-auto max-w-6xl px-4 sm:px-6 py-12 grid sm:grid-cols-2 lg:grid-cols-4 gap-8">
    <div class="lg:col-span-2">
      <div class="flex items-center gap-3">
        <img src="{{ asset('img/portal/logo-unkhair.png') }}" alt="" class="h-12 w-12 rounded-full bg-white p-0.5">
        <div><b class="text-white">UPT PPL FKIP</b><div class="text-sm">Universitas Khairun · Ternate</div></div>
      </div>
      <p class="mt-4 text-sm max-w-md">Unit Pelaksana Teknis Praktik Pengalaman Lapangan, Fakultas Keguruan dan Ilmu Pendidikan Universitas Khairun.</p>
    </div>
    <div>
      <h3 class="font-semibold text-white">Kontak</h3>
      <ul class="mt-3 space-y-2 text-sm">
        @if($data['wa'])<li>WA Admin: <a class="text-emas-400 hover:underline" href="https://wa.me/{{ $data['waLink'] }}" target="_blank" rel="noopener">{{ $data['wa'] }}</a></li>@endif
        @if($data['email'])<li>Email: <span class="text-white">{{ $data['email'] }}</span></li>@endif
        @if($data['laman'])<li>Laman: <a class="text-emas-400 hover:underline" href="{{ $data['lamanUrl'] }}" target="_blank" rel="noopener">{{ $data['laman'] }}</a></li>@endif
      </ul>
    </div>
    <div>
      <h3 class="font-semibold text-white">Tautan</h3>
      <ul class="mt-3 space-y-2 text-sm">
        <li><a class="hover:text-white" href="{{ $data['form'] }}" target="_blank" rel="noopener">Formulir Pendaftaran</a></li>
        <li><a class="hover:text-white" href="{{ route('portal.layanan') }}#sekolah">Sekolah Mitra</a></li>
        <li><a class="hover:text-white" href="{{ route('portal.layanan') }}#unduhan">Unduhan Dokumen</a></li>
        <li><a class="hover:text-white" href="{{ route('login') }}">Masuk Akun</a></li>
      </ul>
    </div>
  </div>
  <div class="border-t border-white/10 py-4 text-center text-xs text-white/50">© {{ date('Y') }} UPT PPL FKIP Universitas Khairun</div>
</footer>

{{-- Lightbox galeri --}}
<div id="lb" class="fixed inset-0 z-50 hidden bg-navy-950/95 p-4 sm:p-10" role="dialog" aria-modal="true" aria-label="Foto kegiatan">
  <button id="lbTutup" class="absolute right-4 top-4 h-11 px-4 rounded-full bg-white/10 text-white hover:bg-white/20">✕ Tutup</button>
  <button id="lbKiri" class="absolute left-2 sm:left-6 top-1/2 -translate-y-1/2 h-12 w-12 rounded-full bg-white/10 text-white text-2xl hover:bg-white/20" aria-label="Sebelumnya">‹</button>
  <button id="lbKanan" class="absolute right-2 sm:right-6 top-1/2 -translate-y-1/2 h-12 w-12 rounded-full bg-white/10 text-white text-2xl hover:bg-white/20" aria-label="Berikutnya">›</button>
  <figure class="h-full flex flex-col items-center justify-center gap-3">
    <img id="lbImg" src="" alt="" class="max-h-[80vh] max-w-full rounded-xl object-contain">
    <figcaption id="lbJudul" class="text-white/85 text-sm"></figcaption>
  </figure>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
<script>
{
  if (window.AOS) AOS.init({ once: true, duration: 650, offset: 60 });

  // Navbar berlatar saat digulir
  const nav = document.getElementById('navbar');
  window.addEventListener('scroll', () => { nav.classList.toggle('bg-navy-950/95', window.scrollY > 40); nav.classList.toggle('shadow-lg', window.scrollY > 40); }, { passive: true });

  // Menu HP
  const bm = document.getElementById('btnMenu'), mh = document.getElementById('menuHp');
  bm.addEventListener('click', () => { const buka = mh.classList.toggle('hidden') === false; bm.setAttribute('aria-expanded', buka); nav.classList.add('bg-navy-950/95'); });
  mh.querySelectorAll('a').forEach(a => a.addEventListener('click', () => mh.classList.add('hidden')));

  // Hitung naik angka statistik
  const io = new IntersectionObserver(es => es.forEach(e => {
    if (!e.isIntersecting) return; const el = e.target, akhir = +el.dataset.hitung; io.unobserve(el);
    if (matchMedia('(prefers-reduced-motion: reduce)').matches || !akhir) return;
    const mulai = performance.now(); const jalan = t => { const p = Math.min(1, (t - mulai) / 900); el.textContent = Math.round(akhir * (1 - Math.pow(1 - p, 3))); if (p < 1) requestAnimationFrame(jalan); }; requestAnimationFrame(jalan);
  }), { threshold: .4 });
  document.querySelectorAll('[data-hitung]').forEach(el => io.observe(el));

  // Lightbox galeri
  const item = [...document.querySelectorAll('.galeri-item')]; let idx = 0;
  const lb = document.getElementById('lb'), img = document.getElementById('lbImg'), jd = document.getElementById('lbJudul');
  const tampil = i => { idx = (i + item.length) % item.length; img.src = item[idx].dataset.src; img.alt = item[idx].dataset.judul; jd.textContent = item[idx].dataset.judul; };
  item.forEach((b, i) => b.addEventListener('click', () => { tampil(i); lb.classList.remove('hidden'); document.body.style.overflow = 'hidden'; }));
  const tutup = () => { lb.classList.add('hidden'); document.body.style.overflow = ''; };
  document.getElementById('lbTutup').addEventListener('click', tutup);
  document.getElementById('lbKiri').addEventListener('click', () => tampil(idx - 1));
  document.getElementById('lbKanan').addEventListener('click', () => tampil(idx + 1));
  lb.addEventListener('click', e => { if (e.target === lb || e.target.tagName === 'FIGURE') tutup(); });
  document.addEventListener('keydown', e => { if (lb.classList.contains('hidden')) return; if (e.key === 'Escape') tutup(); if (e.key === 'ArrowLeft') tampil(idx - 1); if (e.key === 'ArrowRight') tampil(idx + 1); });
}
</script>
</body>
</html>
