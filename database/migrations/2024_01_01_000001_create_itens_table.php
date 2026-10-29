<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('itens', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nome');
            $table->text('descricao');
            $table->enum('status', ['perdido', 'encontrado', 'devolvido', 'doado'])->default('perdido');
            $table->dateTime('data_ocorrencia');
            $table->string('local')->nullable();

            $table->foreignUuid('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->foreignUuid('dono_id')->nullable()->constrained('usuarios')->nullOnDelete();

            $table->timestamps();

            $table->index(['status', 'local']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('itens');
    }
};
