<?php

namespace App\Enums;

enum TipoUsuario: string
{
    case ALUNO = 'aluno';
    case SERVIDOR = 'servidor';
    case RESPONSAVEL = 'responsavel';

    public function label(): string
    {
        return match ($this) {
            self::ALUNO => 'Aluno',
            self::SERVIDOR => 'Servidor',
            self::RESPONSAVEL => 'Responsável',
        };
    }
}
