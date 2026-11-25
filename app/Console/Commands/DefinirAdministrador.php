<?php

namespace App\Console\Commands;

use App\Enums\TipoUsuario;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Define (ou remove) o perfil de servidor administrador de uma conta.
 * Serve para criar o primeiro administrador e para tirar o acesso de
 * alguém, já que a tela do sistema só promove.
 */
class DefinirAdministrador extends Command
{
    protected $signature = 'servidor:administrador {email : E-mail do servidor} {--remover : Tira o perfil de administrador}';

    protected $description = 'Promove um servidor a administrador (ou remove com --remover)';

    public function handle(): int
    {
        $usuario = User::where('email', mb_strtolower(trim($this->argument('email'))))
            ->where('tipo', TipoUsuario::SERVIDOR)
            ->first();

        if (! $usuario) {
            $this->error('Nenhum servidor encontrado com esse e-mail.');

            return self::FAILURE;
        }

        $usuario->forceFill(['administrador' => ! $this->option('remover')])->save();

        $this->info($this->option('remover')
            ? "{$usuario->nome} agora é servidor comum."
            : "{$usuario->nome} agora é servidor administrador.");

        return self::SUCCESS;
    }
}
