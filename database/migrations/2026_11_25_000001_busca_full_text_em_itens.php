<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Full text search (PostgreSQL) para a checagem de itens duplicados.
 *
 * Cria a configuração de busca "pt_unaccent" (português: ignora acentos e
 * reduz as palavras ao radical, então "mochilas" encontra "mochila"), uma
 * coluna "busca" calculada pelo próprio banco a partir de nome (peso maior)
 * e descrição, e um índice GIN sobre ela. Em outros bancos não faz nada: a
 * checagem continua usando a busca por LIKE (ver App\Services\ItemMatchService).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        // A extensão unaccent fica no schema "extensions" no Supabase e em "public" num PostgreSQL comum.
        $schema = DB::table('pg_extension as e')
            ->join('pg_namespace as n', 'n.oid', '=', 'e.extnamespace')
            ->where('e.extname', 'unaccent')
            ->value('n.nspname');

        $mapeamento = ($schema && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $schema))
            ? "\"{$schema}\".unaccent, pg_catalog.portuguese_stem"
            : 'pg_catalog.portuguese_stem';

        DB::unprepared("
            DO \$\$
            BEGIN
                IF NOT EXISTS (
                    SELECT 1 FROM pg_ts_config c
                    JOIN pg_namespace n ON n.oid = c.cfgnamespace
                    WHERE c.cfgname = 'pt_unaccent' AND n.nspname = 'public'
                ) THEN
                    CREATE TEXT SEARCH CONFIGURATION public.pt_unaccent (COPY = pg_catalog.portuguese);
                    ALTER TEXT SEARCH CONFIGURATION public.pt_unaccent
                        ALTER MAPPING FOR hword, hword_part, word WITH {$mapeamento};
                END IF;
            END
            \$\$;
        ");

        DB::statement("
            ALTER TABLE itens ADD COLUMN busca tsvector GENERATED ALWAYS AS (
                setweight(to_tsvector('public.pt_unaccent'::regconfig, coalesce(nome, '')), 'A') ||
                setweight(to_tsvector('public.pt_unaccent'::regconfig, coalesce(descricao, '')), 'B')
            ) STORED
        ");

        DB::statement('CREATE INDEX itens_busca_idx ON itens USING GIN (busca)');
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS itens_busca_idx');
        DB::statement('ALTER TABLE itens DROP COLUMN IF EXISTS busca');
        DB::statement('DROP TEXT SEARCH CONFIGURATION IF EXISTS public.pt_unaccent');
    }
};
