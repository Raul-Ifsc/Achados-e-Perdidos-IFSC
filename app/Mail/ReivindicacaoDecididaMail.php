<?php

namespace App\Mail;

use App\Models\Reivindicacao;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Enviado ao aluno quando sua reivindicação é aprovada ou recusada. */
class ReivindicacaoDecididaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Reivindicacao $reivindicacao) {}

    public function envelope(): Envelope
    {
        $aprovada = $this->reivindicacao->status->value === 'aprovada';

        return new Envelope(
            subject: ($aprovada ? 'Reivindicação aprovada' : 'Reivindicação recusada').' — '.$this->reivindicacao->item->nome,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.reivindicacao-decidida');
    }
}
