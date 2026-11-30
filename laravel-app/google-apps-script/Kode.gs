/**
 * Sinkronisasi Formulir Pendaftaran PLP-II -> Sistem PLP-II (Laravel)
 *
 * Cara pasang (sekali saja):
 * 1. Buka Google Form "Formulir Pendaftaran PLP-II" > titik tiga > Editor skrip (Apps Script).
 * 2. Tempel seluruh kode ini, lalu isi URL_API dan FORM_TOKEN di bawah.
 *    FORM_TOKEN harus SAMA dengan PLP_FORM_TOKEN di file .env Laravel.
 * 3. Simpan, pilih fungsi "pasangPemicu", klik Jalankan, dan izinkan aksesnya.
 * 4. Uji: pilih fungsi "kirimUlangSemua" untuk mengirim jawaban yang sudah ada.
 *
 * Form wajib memuat pertanyaan: Email (atau aktifkan "Kumpulkan alamat email"),
 * NIM, dan Nama Lengkap. Program Studi, Semester, dan Nomor HP/WA bersifat opsional.
 */
const URL_API = 'https://ALAMAT-SISTEM-PLP-ANDA/api/pendaftaran';
const FORM_TOKEN = 'ISI-DENGAN-TOKEN-RAHASIA-YANG-SAMA-DENGAN-.ENV';

function pasangPemicu() {
  const form = FormApp.getActiveForm();
  ScriptApp.getProjectTriggers()
    .filter(t => t.getHandlerFunction() === 'saatFormDikirim')
    .forEach(t => ScriptApp.deleteTrigger(t));
  ScriptApp.newTrigger('saatFormDikirim').forForm(form).onFormSubmit().create();
  Logger.log('Pemicu terpasang.');
}

function saatFormDikirim(e) {
  kirim_(jawabanKeObjek_(e.response));
}

function kirimUlangSemua() {
  const hasil = FormApp.getActiveForm().getResponses().map(r => kirim_(jawabanKeObjek_(r)));
  Logger.log(hasil.join('\n'));
}

function jawabanKeObjek_(response) {
  const data = {};
  const email = response.getRespondentEmail();
  if (email) data['Email'] = email;
  response.getItemResponses().forEach(ir => {
    data[ir.getItem().getTitle()] = ir.getResponse();
  });
  return data;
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
