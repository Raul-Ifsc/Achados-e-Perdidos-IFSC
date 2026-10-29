<?php

namespace App\Enums;

enum StatusReivindicacao: string
{
    case PENDENTE = 'pendente';
    case APROVADA = 'aprovada';
    case RECUSADA = 'recusada';

    public function label(): string
    {
        return match ($this) {
            self::PENDENTE => 'Pendente',
            self::APROVADA => 'Aprovada',
            self::RECUSADA => 'Recusada',
        };
    }
}
