<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Busca de texto que ignora maiúsculas/minúsculas, acentos e hífens, para que
 * "termica" encontre "Térmica", "CANETA" encontre "Caneta" e
 * "guarda chuva" encontre "Guarda-chuva".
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
     * Normaliza texto para busca: remove hífens, espaços extras, minúsculas.
     * Usado tanto no termo digitado quanto na coluna (via SQL).
     */
    public static function normalizar(string $texto): string
    {
        // Remove hífens e espaços extras, mantém apenas alfanuméricos para o padrão LIKE
        return preg_replace('/[\s\-]+/', ' ', trim($texto));
    }

    /**
     * Adiciona "coluna LIKE tolerante a hífens" à consulta.
     * Transforma "guarda chuva" em padrão que casa "guarda-chuva", "guarda chuva", etc.
     * $coluna é sempre um nome fixo do código, nunca texto digitado.
     */
    public static function like($query, string $coluna, string $padrao, string $boolean = 'and'): void
    {
        if (! preg_match('/^[a-z_]+$/', $coluna)) {
            throw new \InvalidArgumentException("Nome de coluna inválido: {$coluna}");
        }

        // Normaliza o padrão: "guarda chuva" -> "guarda chuva" (hífens viram espaço)
        $padraoNormalizado = self::normalizar($padrao);

        if (DB::connection()->getDriverName() !== 'pgsql') {
            // Fallback simples para SQLite/MySQL: usa LIKE normal no padrão normalizado
            $query->where($coluna, 'like', $padraoNormalizado, $boolean);
            return;
        }

        $schema = self::schemaDoUnaccent();

        if ($schema !== null) {
            // PostgreSQL: usa unaccent + regexp_replace para remover hífens da coluna
            // regexp_replace(coluna, '[\s\-]+', ' ', 'g') normaliza a coluna
            // unaccent remove acentos
            // ILIKE ignora maiúsculas
            $sql = "\"{$schema}\".unaccent(regexp_replace({$coluna}, '[\s\\-]+', ' ', 'g')) ILIKE \"{$schema}\".unaccent(?)";
            $query->whereRaw($sql, [$padraoNormalizado], $boolean);
        } else {
            // Sem unaccent: usa ILIKE + regexp_replace para hífens
            $sql = "regexp_replace({$coluna}, '[\s\\-]+', ' ', 'g') ILIKE ?";
            $query->whereRaw($sql, [$padraoNormalizado], $boolean);
        }
    }

    /**
     * Escapa %, _ e \ do texto digitado, para valerem como caracteres
     * comuns e não como curinga do LIKE.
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
