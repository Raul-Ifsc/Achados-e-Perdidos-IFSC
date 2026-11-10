<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Fora de transação: se o CREATE EXTENSION falhar (falta de permissão),
    // a transação do PostgreSQL ficaria abortada e travaria as migrations seguintes.
    public $withinTransaction = false;

    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        // Permite buscar "termica" e achar "Térmica" (ver App\Support\Busca).
        // No Supabase as extensões ficam no schema "extensions" (recomendado por
        // eles); num PostgreSQL comum o schema não existe e vale o padrão ("public").
        // Se não der para criar (ex.: sem permissão), a busca continua funcionando,
        // só passa a diferenciar acentos.
        try {
            $temSchemaExtensions = DB::table('pg_namespace')->where('nspname', 'extensions')->exists();

            DB::statement($temSchemaExtensions
                ? 'CREATE EXTENSION IF NOT EXISTS unaccent WITH SCHEMA extensions'
                : 'CREATE EXTENSION IF NOT EXISTS unaccent');
        } catch (\Throwable $e) {
            logger()->warning('Extensão unaccent não pôde ser criada: '.$e->getMessage());
        }
    }

    public function down(): void
    {
        // Não remove a extensão: ela pode estar em uso por outros bancos/esquemas.
    }
};
