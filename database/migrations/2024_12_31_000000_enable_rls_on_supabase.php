<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Proteção para uso no Supabase.
 *
 * O Supabase expõe, por padrão, todas as tabelas do schema "public" numa API
 * REST automática, acessível com uma chave "anon" que não é secreta. Tabelas
 * criadas por migration NÃO vêm com RLS (Row Level Security) ligado — então,
 * sem esta proteção, qualquer pessoa com a URL e a chave anon do projeto
 * poderia ler e alterar tabelas como "usuarios" (inclusive os hashes de senha).
 *
 * Ligar o RLS sem criar nenhuma policy bloqueia essa API por completo. O
 * Laravel não é afetado: ele conecta como o dono das tabelas (role "postgres"),
 * que ignora o RLS.
 *
 * Só age quando as roles "anon" e "authenticated" existem (ou seja, no
 * Supabase). Num PostgreSQL comum não faz nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->alterarTabelas('ENABLE');
    }

    public function down(): void
    {
        $this->alterarTabelas('DISABLE');
    }

    private function alterarTabelas(string $acao): void
    {
        if (! $this->ehSupabase()) {
            return;
        }

        $tabelas = DB::table('pg_tables')->where('schemaname', 'public')->pluck('tablename');

        foreach ($tabelas as $tabela) {
            DB::statement('ALTER TABLE "public"."'.str_replace('"', '""', $tabela).'" '.$acao.' ROW LEVEL SECURITY');
        }
    }

    private function ehSupabase(): bool
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return false;
        }

        return DB::table('pg_roles')->whereIn('rolname', ['anon', 'authenticated'])->count() === 2;
    }
};
