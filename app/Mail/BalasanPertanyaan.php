<?php

namespace App\Mail;

use App\Models\Pertanyaan;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Email balasan admin untuk pertanyaan dari landing page. */
class BalasanPertanyaan extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Pertanyaan $pertanyaan, public string $isiBalasan)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Balasan pertanyaan Anda - Dhafin Laundry');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.balasan-pertanyaan');
    }
}
