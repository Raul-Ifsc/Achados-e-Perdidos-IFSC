<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            // Só faz sentido para tipo = servidor: servidor administrador (true) ou servidor comum (false).
            $table->boolean('administrador')->default(false);
        });

        // Os servidores que já existem tinham acesso total; viram administradores para
        // ninguém perder acesso (e para haver quem promova os próximos). Para tirar o
        // acesso de alguém: php artisan servidor:administrador email@ifsc.edu.br --remover
        DB::table('usuarios')->where('tipo', 'servidor')->update(['administrador' => true]);
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropColumn('administrador');
        });
    }
};
