<?php

return [
    // Token rahasia yang sama harus diisi di Google Apps Script (FORM_TOKEN).
    'form_token' => env('PLP_FORM_TOKEN'),

    // Alamat portal publik (GitHub Pages).
    'portal_url' => env('PLP_PORTAL_URL', 'https://dalpinggaming-dev.github.io/portal-plp2/'),

    // Batas ukuran unggah berkas (kilobyte) dan ekstensi yang diizinkan.
    'max_upload_kb' => (int) env('PLP_MAX_UPLOAD_KB', 5120),
    'mimes' => 'pdf,doc,docx,jpg,jpeg,png',

    // Kirim email kata sandi awal saat akun diaktifkan (butuh konfigurasi MAIL_* di .env).
    'kirim_email_akun' => (bool) env('PLP_KIRIM_EMAIL_AKUN', false),

    // Kecocokan prodi -> jenjang sekolah untuk pembagian lokasi (pola regex => jenjang).
    'jenjang_prodi' => [
        '/(pgsd|guru sekolah dasar)/i' => ['SD'],
        '/(paud)/i' => ['TK'],
    ],
    // Prodi lain (dan prodi kosong) ditempatkan di jenjang berikut.
    'jenjang_default' => ['SMP', 'SMA', 'SMK'],

    // Singkatan prodi pada dokumen rekap pembagian lokasi (pola regex => singkatan).
    'singkatan_prodi' => [
        '/paud/i' => 'PAUD',
        '/(pgsd|guru sekolah dasar)/i' => 'PGSD',
        '/(ppkn|pancasila)/i' => 'PPKn',
        '/bahasa inggris/i' => 'Pend. B. Inggris',
        '/bahasa dan sastra indonesia/i' => 'PBSI',
        '/\bipa\b/i' => 'Pend. IPA',
    ],
];
