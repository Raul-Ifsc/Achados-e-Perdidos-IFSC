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
    private static ?bool $temUnaccent = null;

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

        if (self::temUnaccent()) {
            $query->whereRaw("unaccent({$coluna}) ILIKE unaccent(?)", [$padrao], $boolean);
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

    private static function temUnaccent(): bool
    {
        return self::$temUnaccent ??= DB::table('pg_extension')->where('extname', 'unaccent')->exists();
    }
}
