<?php

namespace Database\Seeders;

use App\Enums\TipoUsuario;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Popula o banco só com uma conta de Servidor de exemplo. Alunos agora
 * criam a própria conta pela tela de Cadastro (com e-mail institucional
 * real de @aluno.ifsc.edu.br), então não há mais aluno fixo no seeder.
 * O Servidor continua fixo aqui porque, nesta fase de testes, não há
 * acesso a um e-mail institucional de servidor de verdade para se
 * autocadastrar.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Servidor administrador: é quem promove os demais servidores e cadastra responsáveis.
        User::forceCreate([
            'nome' => 'Servidor',
            'email' => 'servidor@ifsc.edu.br',
            'password' => Hash::make('senha123'),
            'tipo' => TipoUsuario::SERVIDOR,
            'administrador' => true,
        ]);
    }
}
