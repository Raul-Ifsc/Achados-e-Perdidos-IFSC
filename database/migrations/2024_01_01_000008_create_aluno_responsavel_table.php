<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabela de vínculo muitos-para-muitos: um responsável pode
        // responder por vários alunos, e um aluno pode ter mais de um
        // responsável (ex.: pai e mãe cadastrados separadamente).
        Schema::create('aluno_responsavel', function (Blueprint $table) {
            $table->foreignUuid('aluno_id')->constrained('usuarios')->cascadeOnDelete();
            $table->foreignUuid('responsavel_id')->constrained('usuarios')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['aluno_id', 'responsavel_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aluno_responsavel');
    }
};
