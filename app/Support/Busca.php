<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Busca de texto que ignora maiúsculas/minúsculas e acentos, para que
 * "termica" encontre "Térmica" e "CANETA" encontre "Caneta".
 *
 * No MySQL isso vinha "de graça" do collation padrão (utf8mb4_unicode_ci).
 * No PostgreSQL o LIKE diferencia maiúsculas e acentos, então usamos
 * ILIKE + a extensão "unaccent" (criada pela migration de mesmo nome).
 * Se a extensão não estiver disponível, cai para ILIKE puro (só ignora
 * maiúsculas) em vez de quebrar a busca.
 */
final class Busca
{
    private static bool $schemaResolvido = false;
    private static ?string $schemaUnaccent = null;

    /**
     * Adiciona "coluna LIKE padrão" à consulta (use $boolean = 'or' para OU).
     * $coluna é sempre um nome fixo do código, nunca texto digitado.
     */
    public static function like($query, string $coluna, string $padrao, string $boolean = 'and'): void
    {
        if (! preg_match('/^[a-z_]+$/', $coluna)) {
            throw new \InvalidArgumentException("Nome de coluna inválido: {$coluna}");
        }

        if (DB::connection()->getDriverName() !== 'pgsql') {
            $query->where($coluna, 'like', $padrao, $boolean);
            return;
        }

        $schema = self::schemaDoUnaccent();

        if ($schema !== null) {
            // O schema é qualificado de propósito: em hospedagens como o Supabase a
            // extensão fica no schema "extensions", fora do search_path ("public").
            $query->whereRaw("\"{$schema}\".unaccent({$coluna}) ILIKE \"{$schema}\".unaccent(?)", [$padrao], $boolean);
        } else {
            $query->where($coluna, 'ilike', $padrao, $boolean);
        }
    }

    /**
     * Escapa %, _ e \ do texto digitado, para valerem como caracteres
     * comuns e não como curinga do LIKE (um "\" no fim do texto, por
     * exemplo, gera erro no PostgreSQL).
     */
    public static function escapar(string $texto): string
    {
        return addcslashes($texto, '\\%_');
    }

    /**
     * Descobre em qual schema a extensão unaccent está instalada ("public" num
     * PostgreSQL local, "extensions" no Supabase). Null = não instalada.
     */
    private static function schemaDoUnaccent(): ?string
    {
        if (! self::$schemaResolvido) {
            $schema = DB::table('pg_extension as e')
                ->join('pg_namespace as n', 'n.oid', '=', 'e.extnamespace')
                ->where('e.extname', 'unaccent')
                ->value('n.nspname');

            // Vai entre aspas na SQL, então só aceita nomes de schema "normais".
            self::$schemaUnaccent = ($schema && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $schema)) ? $schema : null;
            self::$schemaResolvido = true;
        }

        return self::$schemaUnaccent;
    }
}
