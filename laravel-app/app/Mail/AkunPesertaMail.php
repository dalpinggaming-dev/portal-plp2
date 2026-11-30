<?php

namespace App\Mail;

use App\Models\Peserta;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AkunPesertaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Peserta $peserta, public string $sandi) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Akun Peserta PLP-II FKIP Universitas Khairun');
    }

    public function content(): Content
    {
        return new Content(text: 'emails.akun');
    }
}
