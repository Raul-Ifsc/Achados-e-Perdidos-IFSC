<?php

namespace App\Services;

use App\Models\Item;
use App\Support\Busca;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Motor de match e similaridade citado no relatório técnico
 * (item 3.3.4 "Desafios e soluções adotadas"): evita cadastros
 * duplicados alertando o usuário quando um item de nome/descrição
 * semelhante já foi registrado no sistema.
 *
 * No PostgreSQL usa full text search (coluna "busca" dos itens, criada pela
 * migration busca_full_text_em_itens): ignora acentos e maiúsculas, reconhece
 * variações da palavra ("mochilas" x "mochila"), aceita o termo ainda sendo
 * digitado ("mochi") e ordena pelos itens mais parecidos. Em outros bancos
 * (ex.: SQLite de testes) cai para a busca simples por LIKE.
 */
class ItemMatchService
{
    private const CAMPOS = ['id', 'nome', 'status', 'local', 'data_ocorrencia'];

    /**
     * Retorna itens potencialmente correspondentes a um texto digitado
     * no formulário de cadastro (GET /itens/match).
     */
    public function buscarSemelhantes(string $texto, int $limite = 5): Collection
    {
        $texto = trim($texto);

        if (mb_strlen($texto) < 3) {
            return collect();
        }

        if (DB::connection()->getDriverName() === 'pgsql') {
            return $this->buscarPorFullText($texto, $limite);
        }

        return $this->buscarPorLike($texto, $limite);
    }

    /** Full text search: primeiro exige todas as palavras; se nada casar, aceita qualquer uma. */
    private function buscarPorFullText(string $texto, int $limite): Collection
    {
        // Normaliza: hífens viram espaço, remove acentos (to_tsquery com pt_unaccent já faz isso)
        $textoNormalizado = \App\Support\Busca::normalizar($texto);

        // Só letras e números entram na consulta, então o texto digitado nunca
        // vira operador do tsquery (& | ! : etc.). Palavras de 1 letra não ajudam.
        preg_match_all('/[\p{L}\p{N}]{2,}/u', $textoNormalizado, $achadas);
        $palavras = array_values(array_unique(array_map('mb_strtolower', $achadas[0])));

        if ($palavras === []) {
            return collect();
        }

        // ":*" casa também o começo da palavra, para funcionar enquanto a pessoa digita.
        $termos = array_map(fn (string $p) => $p.':*', $palavras);

        foreach ([implode(' & ', $termos), implode(' | ', $termos)] as $consulta) {
            $itens = Item::query()
                ->select(self::CAMPOS)
                ->whereRaw("busca @@ to_tsquery('public.pt_unaccent'::regconfig, ?)", [$consulta])
                ->orderByRaw("ts_rank(busca, to_tsquery('public.pt_unaccent'::regconfig, ?)) desc", [$consulta])
                ->latest('data_ocorrencia')
                ->limit($limite)
                ->get();

            if ($itens->isNotEmpty() || count($termos) === 1) {
                return $itens;
            }
        }

        return collect();
    }

    /** Alternativa sem full text (bancos que não são PostgreSQL). */
    private function buscarPorLike(string $texto, int $limite): Collection
    {
        $termo = Busca::escapar($texto);

        $casaNoNome = function ($query) use ($termo) {
            Busca::like($query, 'nome', "{$termo}%");
            Busca::like($query, 'nome', "% {$termo}%", 'or');
        };

        // Primeiro tenta achar pelo nome; só usa a descrição como critério
        // secundário se nenhum item tiver esse termo no nome.
        $porNome = Item::query()->where($casaNoNome);

        if ($porNome->clone()->exists()) {
            return $porNome->latest('data_ocorrencia')->limit($limite)->get(self::CAMPOS);
        }

        return Item::query()
            ->where(function ($query) use ($termo, $casaNoNome) {
                $query->where($casaNoNome);
                Busca::like($query, 'descricao', "{$termo}%", 'or');
                Busca::like($query, 'descricao', "% {$termo}%", 'or');
            })
            ->latest('data_ocorrencia')
            ->limit($limite)
            ->get(self::CAMPOS);
    }
}
