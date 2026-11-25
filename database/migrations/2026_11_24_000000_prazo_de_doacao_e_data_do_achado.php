<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('item_encontrados', function (Blueprint $table) {
            // Prazo (em meses) até o item poder ser doado/descartado; definido pelo servidor.
            $table->unsignedSmallInteger('meses_para_doacao')->default(6);
            // Quando o item passou a ficar sob custódia (início da contagem do prazo).
            $table->dateTime('encontrado_em')->nullable();
        });

        // Itens que já estavam encontrados: a custódia começou na data do achado.
        DB::statement('UPDATE item_encontrados SET encontrado_em = itens.data_ocorrencia FROM itens WHERE itens.id = item_encontrados.item_id');
    }

    public function down(): void
    {
        Schema::table('item_encontrados', function (Blueprint $table) {
            $table->dropColumn(['meses_para_doacao', 'encontrado_em']);
        });
    }
};
