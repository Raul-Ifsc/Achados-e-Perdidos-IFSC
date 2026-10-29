<?php

namespace App\Mail;

use App\Models\Item;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Enviado ao dono definido manualmente pelo servidor, avisando que o item está disponível para retirada. */
class ItemEncontradoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Item $item) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Item disponível para retirada — '.$this->item->nome,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.item-encontrado');
    }
}
