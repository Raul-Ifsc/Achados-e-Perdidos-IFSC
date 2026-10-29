<?php

namespace App\Mail;

use App\Models\Reivindicacao;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Enviado ao servidor responsável quando um aluno registra "É meu" em um item. */
class ReivindicacaoRecebidaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Reivindicacao $reivindicacao) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nova reivindicação — '.$this->reivindicacao->item->nome,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.reivindicacao-recebida');
    }
}
