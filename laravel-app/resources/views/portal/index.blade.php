<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Portal PLP-II FKIP</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
/* VOICE: resmi namun ramah, portal layanan kampus
   IDEA: portal layanan berbentuk "orbit" menu di atas peta titik, seperti gerbang layanan digital
   PICTURE: lambang PLP-II di tengah, dikelilingi enam lingkaran menu kaca
   COLOUR and TYPE: biru langit penuh layar, aksen magenta pada ikon; Plus Jakarta Sans
   LAYOUT: Halaman sambutan -> menu orbit -> halaman per menu (navigasi #hash) */
:root{color-scheme:light dark;
--sky1:light-dark(#2f8fd6,#0b2a4a);--sky2:light-dark(#62b0f7,#123f6e);
--glass:light-dark(rgba(255,255,255,.86),rgba(18,48,82,.86));
--ink:light-dark(#143352,#e6f1fb);--muted:light-dark(#4d6a86,#a9c3dc);
--blue:light-dark(#1f7fc9,#7cc3ff);--mag:light-dark(#d6246e,#ff6fa6);
--line:light-dark(rgba(20,51,82,.12),rgba(230,241,251,.14))}
:root[data-theme=light]{color-scheme:light}:root[data-theme=dark]{color-scheme:dark}
*{box-sizing:border-box;min-width:0}
html,body{height:100%}
body{margin:0;color:var(--ink);font:16px/1.55 "Plus Jakarta Sans",system-ui,sans-serif;overflow-x:clip;
background:linear-gradient(160deg,var(--sky1),var(--sky2));background-attachment:fixed;min-height:100vh}
.dots{position:fixed;inset:0;pointer-events:none;
background-image:radial-gradient(rgba(255,255,255,.55) 1.4px,transparent 1.6px);background-size:14px 14px;
-webkit-mask:radial-gradient(ellipse 60% 38% at 50% 58%,#000 30%,transparent 72%);mask:radial-gradient(ellipse 60% 38% at 50% 58%,#000 30%,transparent 72%);opacity:.7}
.spark{position:fixed;inset:0;pointer-events:none}
.spark i{position:absolute;width:7px;height:7px;border-radius:50%;background:#fff;opacity:.75;animation:fl 9s ease-in-out infinite alternate}
@keyframes fl{to{transform:translateY(-26px)}}
header.top{position:fixed;top:0;left:0;right:0;z-index:5;display:flex;align-items:center;gap:10px;padding:16px max(3vw,14px)}
.hello{color:#fff;font-weight:700;font-size:15px;flex:1}
.ibtn{height:44px;min-width:44px;border-radius:22px;border:1px solid rgba(255,255,255,.55);background:rgba(255,255,255,.18);color:#fff;
display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:0 14px;font:600 14px "Plus Jakarta Sans",sans-serif;cursor:pointer;backdrop-filter:blur(6px)}
.ibtn:hover{background:rgba(255,255,255,.3)}
.ibtn svg{width:18px;height:18px}
button:focus-visible,a:focus-visible,input:focus-visible{outline:3px solid #ffd84d;outline-offset:2px}
main{min-height:100vh;display:grid;place-items:center;padding:84px max(4vw,14px) 40px}
.view{display:none;width:100%;max-width:1040px;animation:in .5s ease both}
.view.on{display:block}
@keyframes in{from{opacity:0;transform:scale(.97) translateY(8px)}}
/* sambutan */
.splash{text-align:center;color:#fff}
.splash h1{margin:0;font-size:clamp(30px,5vw,46px);line-height:1.1;font-weight:700;text-wrap:balance}
.chip{display:inline-block;background:#fff;border-radius:10px;padding:2px 12px;margin-left:6px}
.chip b{color:var(--mag)}.chip span{color:#1f7fc9}
.splash p.sub{margin:8px 0 14px;font-size:clamp(18px,2.4vw,24px)}
.pill{display:inline-block;background:rgba(255,255,255,.88);color:#1f7fc9;font-weight:700;border-radius:12px;padding:6px 18px;font-size:clamp(16px,2vw,22px)}
.emb{width:clamp(170px,24vw,230px);aspect-ratio:1;margin:28px auto;border-radius:50%;background:rgba(255,255,255,.9);display:grid;place-items:center;
box-shadow:0 0 0 10px rgba(255,255,255,.22),0 24px 50px rgba(10,50,100,.3)}
.emb svg{width:72%}
.quote{display:inline-block;border:1px solid rgba(255,255,255,.5);background:rgba(255,255,255,.16);border-radius:12px;padding:10px 20px;font-style:italic;font-size:14px}
.go{margin-top:22px;height:50px;padding:0 28px;border-radius:25px;border:0;background:#fff;color:#1f7fc9;font:700 16px "Plus Jakarta Sans",sans-serif;cursor:pointer;box-shadow:0 10px 26px rgba(10,50,100,.25)}
.go:hover{transform:translateY(-2px)}
/* menu orbit */
.stage{position:relative;width:100%;max-width:900px;margin:0 auto;aspect-ratio:900/640}
.orb,.core{position:absolute;transform:translate(-50%,-50%);border-radius:50%;aspect-ratio:1}
.core{left:50%;top:52%;width:30%;background:rgba(255,255,255,.92);border:3px solid var(--mag);display:grid;place-items:center;box-shadow:0 0 60px rgba(255,255,255,.55)}
.core svg{width:68%}
.orb{width:19.5%;border:3px solid rgba(214,36,110,.35);background:radial-gradient(circle at 35% 30%,#fff,#e2f0fd 70%);
display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;padding:10px;text-align:center;
color:#1f7fc9;font:700 clamp(13px,1.6vw,16px)/1.25 "Plus Jakarta Sans",sans-serif;cursor:pointer;box-shadow:0 14px 30px rgba(10,50,100,.22);transition:transform .25s,box-shadow .25s}
.orb:nth-child(odd){border-color:rgba(31,127,201,.45)}
.orb:hover{transform:translate(-50%,-50%) scale(1.07);box-shadow:0 18px 40px rgba(10,50,100,.32)}
.orb.dim{opacity:.25}
.ico{width:clamp(40px,5.4vw,58px);aspect-ratio:1;border-radius:50%;background:rgba(214,36,110,.1);display:grid;place-items:center;color:var(--mag)}
.ico svg{width:56%;height:56%}
.under{text-align:center;margin-top:34px}
.mbtn{display:inline-flex;align-items:center;gap:12px;background:rgba(255,255,255,.9);border:2px solid rgba(255,255,255,.95);border-radius:14px;padding:8px 22px 8px 8px;color:#1f7fc9;font:700 15px "Plus Jakarta Sans",sans-serif;cursor:pointer;box-shadow:0 10px 24px rgba(10,50,100,.2)}
.mbtn .ico{width:44px}
.search{display:none;max-width:420px;margin:0 auto 14px}
.search.on{display:block}
.search input,.field input{width:100%;height:46px;border-radius:23px;border:1px solid var(--line);padding:0 18px;font:16px "Plus Jakarta Sans",sans-serif;background:var(--glass);color:var(--ink)}
@media(max-width:640px){
 .stage{aspect-ratio:auto;display:grid;grid-template-columns:1fr 1fr;gap:14px;justify-items:center}
 .core{position:relative;transform:none;left:auto;top:auto;grid-column:1/-1;width:150px}
 .orb{position:relative;transform:none;left:auto!important;top:auto!important;width:min(42vw,170px)}
 .orb:hover{transform:scale(1.04)}}
/* halaman isi */
.panel{background:var(--glass);backdrop-filter:blur(10px);border-radius:24px;padding:clamp(20px,3.4vw,40px);box-shadow:0 24px 60px rgba(10,50,100,.28)}
.ph{display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:18px}
.ph h2{margin:0;font-size:clamp(24px,3.4vw,34px);line-height:1.1;flex:1}
.back{height:44px;border-radius:22px;border:1px solid var(--line);background:transparent;color:var(--blue);font:600 14px "Plus Jakarta Sans",sans-serif;padding:0 16px;cursor:pointer}
.back:hover{background:rgba(31,127,201,.08)}
.lead{color:var(--muted);max-width:68ch;margin:0 0 20px}
.note{font-size:13px;color:var(--muted);margin-top:16px}
.steps{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin:0 0 22px;padding:0;list-style:none;counter-reset:s}
.steps li{border:1px solid var(--line);border-radius:16px;padding:16px;counter-increment:s}
.steps li::before{content:counter(s);display:grid;place-items:center;width:34px;height:34px;border-radius:50%;background:var(--mag);color:#fff;font-weight:700;margin-bottom:8px}
.steps b{display:block}
.cta{display:inline-flex;align-items:center;height:48px;padding:0 24px;border-radius:24px;background:var(--blue);color:#fff;font-weight:700;text-decoration:none}
.cta.alt{background:transparent;color:var(--blue);border:2px solid var(--blue)}
.row{display:flex;gap:12px;flex-wrap:wrap}
.tl{list-style:none;margin:0;padding:0}
.tl li{display:grid;grid-template-columns:170px 1fr;gap:16px;padding:14px 0;border-bottom:1px solid var(--line)}
.tl time{font-weight:700;color:var(--blue);white-space:nowrap}
@media(max-width:600px){.tl li{grid-template-columns:1fr;gap:2px}}
table{width:100%;border-collapse:collapse}
th,td{text-align:left;padding:10px 8px;border-bottom:1px solid var(--line);vertical-align:top}
th{font-size:13px;color:var(--muted);font-weight:600}
.field{margin-bottom:14px;max-width:420px}
.docs{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:12px}
.doc{display:flex;gap:12px;align-items:center;border:1px solid var(--line);border-radius:16px;padding:14px;color:var(--ink);text-decoration:none}
.doc:hover{border-color:var(--blue)}
.doc small{display:block;color:var(--muted)}
.ann{border-left:4px solid var(--mag);padding:6px 0 6px 16px;margin-bottom:16px}
.ann time{font-size:13px;color:var(--muted)}
.ann h3{margin:2px 0 4px;font-size:18px}
.empty{color:var(--muted);padding:14px 0}
.out{margin-top:12px;font-weight:600}
@media(max-width:600px){.hello{font-size:13px}.lbl{display:none}.under{margin-top:18px}}
@media(prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}
@media(max-width:600px){table{font-size:13px}.stack thead{display:none}.stack tr{display:grid;padding-block:10px}.stack td{display:flow-root;border:0;padding:3px 0;padding-inline-start:8em;text-align:start}.stack td::before{content:attr(data-l);float:inline-start;width:7.5em;margin-inline-start:-8em;white-space:normal;color:var(--muted)}.stack td:empty{display:none}}
</style>
<script>new MutationObserver(()=>{for(const c of document.querySelectorAll('.stack td:not([data-l])')){let i=0,p=c;while(p=p.previousElementSibling)i+=p.colSpan;c.dataset.l=c.closest('table').rows[0].cells[i]?.textContent||''}}).observe(document,{childList:true,subtree:true})</script>
</head>
<body>
<div class="dots"></div><div class="spark" id="spark"></div>

<header class="top">
 <div class="hello">{{ $cfg['salam'] }}</div>
 <button class="ibtn" id="bSearch" aria-label="Cari menu"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg></button>
 <button class="ibtn" data-go="pengumuman" aria-label="Pengumuman"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10 21h4"/></svg></button>
 <a class="ibtn" id="lnkLogin" href="#" style="text-decoration:none"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="M10 17l5-5-5-5M15 12H3"/></svg><span class="lbl">Masuk Akun</span></a>
 <a class="ibtn" href="{{ route('portal') }}" style="text-decoration:none"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 11 12 4l9 7"/><path d="M5 10v10h14V10"/></svg><span class="lbl">Beranda</span></a>
</header>

<svg width="0" height="0" style="position:absolute">
 <symbol id="emblem" viewBox="0 0 200 200">
  <circle cx="100" cy="46" r="13" fill="#d6246e"/>
  <path d="M100 66 L100 132" stroke="#9aa9b8" stroke-width="7" stroke-linecap="round"/>
  <path d="M30 92 Q65 78 100 96 Q135 78 170 92 L170 138 Q135 124 100 142 Q65 124 30 138Z" fill="#2a9ad8"/>
  <path d="M100 96 L100 142" stroke="#fff" stroke-width="4"/>
  <path d="M44 100 Q72 90 92 102M44 114 Q72 104 92 116M108 102 Q128 90 156 100M108 116 Q128 104 156 114" stroke="#fff" stroke-width="3" fill="none" opacity=".75"/>
  <text x="100" y="180" text-anchor="middle" font-family="Plus Jakarta Sans,sans-serif" font-weight="800" font-size="34" fill="#1f7fc9">PLP<tspan fill="#d6246e">-II</tspan></text>
 </symbol>
</svg>

<main>
 <!-- 1. HALAMAN SAMBUTAN -->
 <section class="view splash" id="v-beranda">
  <h1>Selamat Datang di <span class="chip"><b>PORTAL</b> <span>PLP-II</span></span></h1>
  <p class="sub">Pengenalan Lapangan Persekolahan II</p>
  <span class="pill">UPT PPL FKIP Universitas Khairun</span>
  <div class="emb"><svg><use href="#emblem"/></svg></div>
  <div class="quote">"Belajar di sekolah, tumbuh menjadi pendidik profesional."</div><br>
  <button class="go" data-go="menu">Masuk ke Menu Layanan</button>
 </section>

 <!-- 2. MENU ORBIT -->
 <section class="view" id="v-menu">
  <div class="search" id="searchBox"><input id="qMenu" type="search" placeholder="Cari menu layanan…" aria-label="Cari menu layanan"></div>
  <div class="stage" id="stage">
   <div class="core"><svg><use href="#emblem"/></svg></div>
  </div>
  <div class="under"><button class="mbtn" data-go="pengumuman"><span class="ico" id="icoAnn"></span>Pengumuman PLP-II</button></div>
 </section>

 <!-- 3. HALAMAN PER MENU -->
 <section class="view" id="v-pendaftaran"><div class="panel">
  <div class="ph"><h2>Pendaftaran PLP-II</h2><button class="back" data-go="menu">← Kembali ke Menu</button></div>
  <p class="lead">Pendaftaran dilakukan melalui Formulir Pendaftaran PLP-II (Google Form). Data yang masuk akan diverifikasi oleh UPT PPL sebelum penempatan sekolah mitra.</p>
  <ol class="steps">
   <li><b>Unduh berkas pendukung</b>Surat Rekomendasi, Surat Pernyataan, Persyaratan, dan Biodata sesuai program studi.</li>
   <li><b>Isi formulir online</b>Masuk dengan akun Google, isi data diri sesuai KTM/KRS.</li>
   <li><b>Unggah 4 berkas</b>KRS, KHS, Pas Foto 3×4 latar merah, dan Surat Rekomendasi.</li>
   <li><b>Gabung grup WhatsApp</b>Grup peserta dan panitia PLP-II untuk informasi kegiatan.</li>
   <li><b>Lapor ke TU prodi</b>Serahkan berkas fisik ke TU program studi masing-masing.</li>
   <li><b>Pantau pengumuman</b>Pembekalan dan penempatan sekolah mitra diumumkan di portal.</li>
  </ol>
  <div class="row"><a class="cta" id="lnkForm" href="#" target="_blank" rel="noopener">Buka Formulir Pendaftaran</a><button type="button" class="cta alt" id="btnAlur" style="cursor:pointer;background:none;font:inherit;font-weight:700">Lihat Dokumen Persyaratan</button></div>
  <figure style="margin:20px 0 0">
   <button type="button" id="thumbAlur" style="border:0;padding:0;background:none;cursor:zoom-in;display:block;width:100%;max-width:420px" aria-label="Perbesar gambar alur pendaftaran">
    <img src="{{ $cfg['alurUrl'] }}" alt="Alur Pendaftaran PLP-II: syarat utama, 6 langkah pendaftaran, dan berkas fisik yang dikumpulkan ke TU prodi" style="width:100%;border-radius:14px;box-shadow:0 10px 30px rgba(10,50,100,.25)" loading="lazy">
   </button>
   <figcaption class="note">Klik gambar untuk memperbesar. Syarat utama, berkas yang diunggah, dan berkas fisik ke TU prodi.</figcaption>
  </figure>
  <h3 style="margin:26px 0 8px;font-size:19px">Cek Status Pendaftaran</h3>
  <form id="fCek" class="row" style="align-items:center">
   <div class="field" style="margin:0;flex:1;min-width:220px"><input id="npmCek" type="search" inputmode="numeric" placeholder="Ketik NPM Anda…" aria-label="NPM" required></div>
   <button class="cta" style="border:0;cursor:pointer">Cek Status</button>
  </form>
  <div id="hasilCek" class="out" aria-live="polite"></div>
 </div></section>

 <section class="view" id="v-jadwal"><div class="panel">
  <div class="ph"><h2>Jadwal Kegiatan</h2><button class="back" data-go="menu">← Kembali ke Menu</button></div>
  <ul class="tl" id="tlJadwal"></ul>
 </div></section>

 <section class="view" id="v-sekolah"><div class="panel">
  <div class="ph"><h2>Sekolah Mitra</h2><button class="back" data-go="menu">← Kembali ke Menu</button></div>
  <div class="field"><input id="qSek" type="search" placeholder="Cari sekolah atau wilayah…" aria-label="Cari sekolah"></div>
  <table class="stack"><thead><tr><th>Sekolah</th><th>Jenjang</th><th>Wilayah</th><th>Peserta</th></tr></thead><tbody id="tbSek"></tbody></table>
  <p class="note">Data diperbarui otomatis dari Sistem PLP-II UPT PPL FKIP Unkhair.</p>
 </div></section>

 <section class="view" id="v-pembimbing"><div class="panel">
  <div class="ph"><h2>Dosen &amp; Guru Pamong</h2><button class="back" data-go="menu">← Kembali ke Menu</button></div>
  <div class="field"><input id="qPem" type="search" placeholder="Cari nama atau sekolah…" aria-label="Cari pembimbing"></div>
  <table class="stack"><thead><tr><th>Nama</th><th>Peran</th><th>Sekolah</th></tr></thead><tbody id="tbPem"></tbody></table>
  <p class="note">Data diperbarui otomatis dari Sistem PLP-II.</p>
 </div></section>

 <section class="view" id="v-unduhan"><div class="panel">
  <div class="ph"><h2>Unduhan Dokumen</h2><button class="back" data-go="menu">← Kembali ke Menu</button></div>
  <p class="lead">Dokumen dibuka di tab baru.</p>
  <div class="docs" id="docs"></div>
 </div></section>

 <section class="view" id="v-sertifikat"><div class="panel">
  <div class="ph"><h2>Sertifikat PLP-II</h2><button class="back" data-go="menu">← Kembali ke Menu</button></div>
  <p class="lead">Sertifikat PLP-II dapat diunduh oleh peserta melalui akun masing-masing setelah diterbitkan UPT PPL. Keaslian sertifikat dapat diverifikasi dengan memindai QR code pada sertifikat.</p>
  <div class="row"><a class="cta" id="lnkDrive" href="#">Masuk Akun untuk Unduh Sertifikat</a><a class="cta alt" id="lnkSim" href="#" target="_blank" rel="noopener">Verifikasi Sertifikat (SIM-PLP)</a></div>
 </div></section>

 <section class="view" id="v-pengumuman"><div class="panel">
  <div class="ph"><h2>Pengumuman</h2><button class="back" data-go="menu">← Kembali ke Menu</button></div>
  <div id="annList"></div>
 </div></section>
</main>
<div id="lightbox" role="dialog" aria-modal="true" aria-label="Alur Pendaftaran PLP-II" style="display:none;position:fixed;inset:0;z-index:50;background:rgba(5,20,40,.88);overflow:auto;padding:56px 12px 24px">
 <button type="button" id="tutupAlur" class="ibtn" style="position:fixed;top:12px;right:12px" aria-label="Tutup">✕ Tutup</button>
 <a class="ibtn" href="{{ $cfg['alurUrl'] }}" download="Alur-Pendaftaran-PLP-II.jpg" style="position:fixed;top:12px;left:12px;text-decoration:none">⤓ Unduh gambar</a>
 <img src="{{ $cfg['alurUrl'] }}" alt="Alur Pendaftaran PLP-II" style="display:block;margin:0 auto;max-width:min(1000px,100%);height:auto;border-radius:10px">
</div>

<script>
{
const CFG = @json($cfg);
const esc=s=>String(s).replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const I={
 pendaftaran:'<path d="M9 4h6v3H9z"/><path d="M7 6H5v15h14V6h-2"/><path d="M9 13h6M9 17h4"/>',
 jadwal:'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
 sekolah:'<path d="M3 21h18M5 21V10l7-5 7 5v11"/><path d="M9 21v-6h6v6M8 12h0M16 12h0"/>',
 pembimbing:'<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14a5 5 0 0 1 6 5"/>',
 unduhan:'<path d="M12 3v12M7 10l5 5 5-5"/><path d="M4 19h16"/>',
 sertifikat:'<rect x="3" y="4" width="18" height="12" rx="2"/><circle cx="12" cy="17" r="3"/><path d="M10 19.5V22l2-1 2 1v-2.5M7 8h10M7 11h6"/>',
 bell:'<path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10 21h4"/>'
};
const svg=k=>`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">${I[k]}</svg>`;
const MENU=[
 {id:"pendaftaran",t:"Pendaftaran PLP-II",x:32,y:16},
 {id:"jadwal",t:"Jadwal Kegiatan",x:68,y:16},
 {id:"sekolah",t:"Sekolah Mitra",x:15,y:52},
 {id:"pembimbing",t:"Dosen & Guru Pamong",x:85,y:52},
 {id:"unduhan",t:"Unduhan Dokumen",x:32,y:88},
 {id:"sertifikat",t:"Sertifikat PLP-II",x:68,y:88}];
const stage=document.getElementById('stage');
stage.insertAdjacentHTML('beforeend',MENU.map(m=>`<button class="orb" data-go="${m.id}" style="left:${m.x}%;top:${m.y}%"><span class="ico">${svg(m.id)}</span>${esc(m.t)}</button>`).join(''));
document.getElementById('icoAnn').innerHTML=svg('bell');

/* isi halaman */
document.getElementById('lnkForm').href=CFG.formDaftar;
document.getElementById('lnkLogin').href=CFG.loginUrl;
const sim=document.getElementById('lnkSim'); if(CFG.simplp){sim.href=CFG.simplp;}else{sim.remove();}
document.getElementById('lnkDrive').href=CFG.loginUrl;
document.getElementById('tlJadwal').innerHTML=CFG.jadwal.length?CFG.jadwal.map(j=>`<li><time>${esc(j[0])}</time><span>${esc(j[1])}</span></li>`).join(''):'<li><span class="empty">Jadwal kegiatan belum diumumkan.</span></li>';
document.getElementById('docs').innerHTML=!CFG.dokumen.length?'<p class="empty">Belum ada dokumen yang dapat diunduh.</p>':CFG.dokumen.map(d=>`<a class="doc" href="${esc(d.u)}" target="_blank" rel="noopener"><span class="ico">${svg('unduhan')}</span><span><b>${esc(d.n)}</b><small>${esc(d.k)}</small></span></a>`).join('');
document.getElementById('annList').innerHTML=!CFG.pengumuman.length?'<p class="empty">Belum ada pengumuman.</p>':CFG.pengumuman.map(a=>`<div class="ann"><time>${esc(a[0])}</time><h3>${esc(a[1])}</h3><div style="white-space:pre-line">${esc(a[2])}</div></div>`).join('');
const table=(el,rows,q,cols)=>{const f=rows.filter(r=>r.join(' ').toLowerCase().includes(q.toLowerCase()));
 el.innerHTML=f.length?f.map(r=>'<tr>'+r.map(c=>`<td>${esc(c)}</td>`).join('')+'</tr>').join(''):`<tr><td colspan="${cols}" class="empty">Data tidak ditemukan.</td></tr>`};
const tbSek=document.getElementById('tbSek'),tbPem=document.getElementById('tbPem');
table(tbSek,CFG.sekolah,'',4);table(tbPem,CFG.pembimbing,'',3);
document.getElementById('qSek').addEventListener('input',e=>table(tbSek,CFG.sekolah,e.target.value,4));
document.getElementById('qPem').addEventListener('input',e=>table(tbPem,CFG.pembimbing,e.target.value,3));

/* gambar alur pendaftaran (lightbox) */
const lb=document.getElementById('lightbox');
const bukaAlur=()=>{lb.style.display='block';document.body.style.overflow='hidden';document.getElementById('tutupAlur').focus();};
const tutupAlur=()=>{lb.style.display='none';document.body.style.overflow='';};
document.getElementById('btnAlur').addEventListener('click',bukaAlur);
document.getElementById('thumbAlur').addEventListener('click',bukaAlur);
document.getElementById('tutupAlur').addEventListener('click',tutupAlur);
lb.addEventListener('click',e=>{if(e.target===lb)tutupAlur();});
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&lb.style.display==='block')tutupAlur();});

/* cek status pendaftaran */
document.getElementById('fCek').addEventListener('submit',async e=>{
 e.preventDefault(); const out=document.getElementById('hasilCek'); const npm=document.getElementById('npmCek').value.trim();
 if(!npm) return; out.textContent='Memeriksa…';
 try{const r=await fetch(CFG.cekUrl+'?npm='+encodeURIComponent(npm),{headers:{Accept:'application/json'}}); const j=await r.json();
  out.innerHTML=j.ditemukan?`<div class="ann"><h3>${esc(j.nama)} · ${esc(npm)}</h3><div>Status: <b>${esc(j.status)}</b></div><div>Sekolah penempatan: <b>${esc(j.sekolah||'belum ditetapkan')}</b></div>${j.dpl?`<div>DPL: ${esc(j.dpl)}</div>`:''}${j.catatan?`<div>Catatan: ${esc(j.catatan)}</div>`:''}</div>`:`<p class="empty">${esc(j.pesan||'NPM tidak ditemukan.')}</p>`;
 }catch(err){out.textContent='Gagal memeriksa. Coba lagi beberapa saat.';}
});

/* pencarian menu */
const sb=document.getElementById('searchBox'),qm=document.getElementById('qMenu');
document.getElementById('bSearch').addEventListener('click',()=>{if(cur()!=='menu')location.hash='menu';sb.classList.add('on');setTimeout(()=>qm.focus(),60)});
qm.addEventListener('input',()=>{const q=qm.value.toLowerCase();stage.querySelectorAll('.orb').forEach(o=>o.classList.toggle('dim',!!q&&!o.textContent.toLowerCase().includes(q)))});

/* navigasi per halaman (#hash) */
const views=[...document.querySelectorAll('.view')].map(v=>v.id.slice(2));
const cur=()=>{const h=location.hash.slice(1);return views.includes(h)?h:'beranda'};
const show=()=>{const c=cur();document.querySelectorAll('.view').forEach(v=>v.classList.toggle('on',v.id==='v-'+c));window.scrollTo(0,0)};
document.addEventListener('click',e=>{const b=e.target.closest('[data-go]');if(b){location.hash=b.dataset.go}});
window.addEventListener('hashchange',show);show();

/* partikel latar */
document.getElementById('spark').innerHTML=Array.from({length:14},(_,i)=>`<i style="left:${(i*37+11)%96}%;top:${(i*53+7)%92}%;animation-delay:-${i*0.7}s;transform:scale(${0.6+(i%3)*0.3})"></i>`).join('');
}
</script>
</body>
</html>
