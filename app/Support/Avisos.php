<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\AvisoNotification;
use Throwable;

/**
 * Envio de avisos. O registro no sistema é gravado antes do e-mail e uma
 * falha no envio (SMTP) não derruba a ação que gerou o aviso.
 */
class Avisos
{
    public static function usuario(User $usuario, string $titulo, string $mensagem, string $url): void
    {
        try {
            $usuario->notify(new AvisoNotification($titulo, $mensagem, $url));
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Avisa o aluno e seus responsáveis, cada um com o texto adequado. */
    public static function aluno(User $aluno, string $titulo, string $paraAluno, string $paraResponsavel, string $url): void
    {
        self::usuario($aluno, $titulo, $paraAluno, $url);

        foreach ($aluno->responsaveisVinculados as $responsavel) {
            self::usuario($responsavel, $titulo, $paraResponsavel, $url);
        }
    }
}
