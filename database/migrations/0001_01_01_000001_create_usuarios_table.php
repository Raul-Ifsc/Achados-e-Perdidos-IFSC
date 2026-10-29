<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nome');
            $table->string('email')->unique(); // UK conforme DER do relatório técnico
            $table->string('password')->nullable(); // nulo até o responsável definir a própria senha
            $table->enum('tipo', ['aluno', 'servidor', 'responsavel']);
            $table->string('matricula')->nullable(); // exclusivo de Aluno
            $table->string('siape')->nullable();     // exclusivo de Servidor
            $table->string('setor')->nullable();     // exclusivo de Servidor
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};
