<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reivindicacoes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('item_id')->constrained('itens')->cascadeOnDelete();
            $table->foreignUuid('aluno_id')->constrained('usuarios')->cascadeOnDelete();
            $table->text('justificativa');
            $table->enum('status', ['pendente', 'aprovada', 'recusada'])->default('pendente');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reivindicacoes');
    }
};
