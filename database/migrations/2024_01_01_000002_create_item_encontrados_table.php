<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_encontrados', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('item_id')->unique()->constrained('itens')->cascadeOnDelete();
            $table->string('local_guarda');
            $table->foreignUuid('responsavel_id')->constrained('usuarios')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_encontrados');
    }
};
