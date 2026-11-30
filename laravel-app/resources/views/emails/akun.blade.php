Yth. {{ $peserta->nama }} (NIM {{ $peserta->nim }}),

Pendaftaran PLP-II Anda telah diverifikasi oleh UPT PPL FKIP Universitas Khairun.
Berikut akun untuk masuk ke Sistem Peserta PLP-II:

Alamat : {{ route('login') }}
Email  : {{ $peserta->email }}
Kata sandi awal : {{ $sandi }}

Demi keamanan, Anda wajib mengganti kata sandi saat pertama kali masuk.

Hormat kami,
UPT PPL FKIP Universitas Khairun
