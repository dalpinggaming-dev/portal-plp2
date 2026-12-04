/**
 * Sambungan Formulir Pendaftaran PLP-II <-> Sistem PLP-II (Laravel)
 * UPT PPL FKIP Universitas Khairun
 *
 * CARA A - TARIK (disarankan, wajib untuk hosting InfinityFree):
 *   Situs mengambil jawaban Form lewat Web App ini, dilindungi token.
 *   1. Buka Google Form "Formulir Pendaftaran PLP-II" > titik tiga > Editor skrip (Apps Script).
 *   2. Hapus kode lama, tempel seluruh kode ini.
 *   3. Isi FORM_TOKEN dengan token dari situs: Admin > Peserta > Sambungan Google Form > Salin.
 *   4. Simpan (ikon disket). Pilih fungsi "ujiCoba" > Jalankan > izinkan akses (sekali saja).
 *   5. Deploy > Deployment baru > jenis "Aplikasi web":
 *        - Jalankan sebagai: Saya
 *        - Siapa yang memiliki akses: Siapa saja
 *      Klik Deploy, salin "URL aplikasi web" (berakhiran /exec).
 *   6. Tempel URL itu di situs: Sambungan Google Form > URL Web App > Simpan.
 *   7. Klik "Tarik dari Google Form" setiap kali ingin mengambil pendaftar baru.
 *   Bila kode ini diubah: Deploy > Kelola deployment > ikon pensil > Versi: Versi baru > Deploy.
 *
 * CARA B - KIRIM OTOMATIS (hanya untuk server yang menerima kiriman dari luar,
 *   mis. hosting kampus/berbayar): isi URL_API, lalu jalankan "pasangPemicu".
 *
 * Form wajib memuat: Email (atau aktifkan "Kumpulkan alamat email"), NIM/NPM, dan Nama Lengkap.
 */
const FORM_TOKEN = 'TEMPEL-TOKEN-DARI-SITUS-DI-SINI';
const URL_API = ''; // Cara B saja, mis. 'https://plp.fkip.unkhair.ac.id/api/pendaftaran'

/* ===================== CARA A: Web App (ditarik situs) ===================== */

function doGet(e) {
  const token = (e && e.parameter && e.parameter.token) || '';
  if (!FORM_TOKEN || FORM_TOKEN.indexOf('TEMPEL-TOKEN') === 0 || token !== FORM_TOKEN) {
    return json_({ ok: false, pesan: 'Token tidak valid.' });
  }
  const data = FormApp.getActiveForm().getResponses().map(jawabanKeObjek_);
  return json_({ ok: true, jumlah: data.length, waktu: new Date().toISOString(), data: data });
}

/** Jalankan dari editor untuk memberi izin dan melihat contoh data di Log. */
function ujiCoba() {
  const semua = FormApp.getActiveForm().getResponses();
  Logger.log('Jumlah jawaban: ' + semua.length);
  if (semua.length) Logger.log(JSON.stringify(jawabanKeObjek_(semua[semua.length - 1]), null, 2));
}

function json_(obj) {
  return ContentService.createTextOutput(JSON.stringify(obj)).setMimeType(ContentService.MimeType.JSON);
}

/* ===================== Bersama ===================== */

function jawabanKeObjek_(response) {
  const data = {};
  const email = response.getRespondentEmail();
  if (email) data['Email'] = email;
  response.getItemResponses().forEach(function (ir) {
    const item = ir.getItem();
    let nilai = ir.getResponse();
    if (item.getType() === FormApp.ItemType.FILE_UPLOAD && Array.isArray(nilai)) {
      nilai = nilai.map(function (id) { return 'https://drive.google.com/open?id=' + id; }).join(', ');
    } else if (Array.isArray(nilai)) {
      nilai = nilai.map(function (v) { return Array.isArray(v) ? v.join(' ') : v; }).join(', ');
    }
    data[item.getTitle()] = nilai === null || nilai === undefined ? '' : String(nilai);
  });
  data['Waktu Pengisian'] = Utilities.formatDate(response.getTimestamp(), 'Asia/Jayapura', 'yyyy-MM-dd HH:mm:ss');
  return data;
}

/* ===================== CARA B: kirim otomatis ===================== */

function pasangPemicu() {
  if (!URL_API) throw new Error('Isi URL_API terlebih dahulu (hanya untuk server yang menerima kiriman dari luar).');
  const form = FormApp.getActiveForm();
  ScriptApp.getProjectTriggers()
    .filter(function (t) { return t.getHandlerFunction() === 'saatFormDikirim'; })
    .forEach(function (t) { ScriptApp.deleteTrigger(t); });
  ScriptApp.newTrigger('saatFormDikirim').forForm(form).onFormSubmit().create();
  Logger.log('Pemicu terpasang.');
}

function saatFormDikirim(e) {
  kirim_(jawabanKeObjek_(e.response));
}

function kirimUlangSemua() {
  const hasil = FormApp.getActiveForm().getResponses().map(function (r) { return kirim_(jawabanKeObjek_(r)); });
  Logger.log(hasil.join('\n'));
}

function kirim_(jawaban) {
  const res = UrlFetchApp.fetch(URL_API, {
    method: 'post',
    contentType: 'application/json',
    headers: { 'X-Form-Token': FORM_TOKEN, 'Accept': 'application/json' },
    payload: JSON.stringify({ jawaban: jawaban }),
    muteHttpExceptions: true,
  });
  const ket = res.getResponseCode() + ' ' + res.getContentText();
  if (res.getResponseCode() !== 200) console.warn('Gagal kirim: ' + ket);
  return ket;
}
