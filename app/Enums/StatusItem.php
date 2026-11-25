<?php

namespace App\Enums;

enum StatusItem: string
{
    case PERDIDO = 'perdido';
    case ENCONTRADO = 'encontrado';
    case DEVOLVIDO = 'devolvido';
    case DOADO = 'doado';

    /** Devolvido e Doado encerram o fluxo: o item não pode mais ser alterado. */
    public function finalizado(): bool
    {
        return $this === self::DEVOLVIDO || $this === self::DOADO;
    }

    public function label(): string
    {
        return match ($this) {
            self::PERDIDO => 'Perdido',
            self::ENCONTRADO => 'Encontrado',
            self::DEVOLVIDO => 'Devolvido',
            self::DOADO => 'Doado/Descartado',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PERDIDO => 'badge-lost',
            self::ENCONTRADO => 'badge-found',
            self::DEVOLVIDO => 'badge-returned',
            self::DOADO => 'badge-donated',
        };
    }
}
