<?php

namespace App\Services;

use App\Models\Item;
use App\Support\Busca;
use Illuminate\Support\Collection;

/**
 * Motor de match e similaridade citado no relatório técnico
 * (item 3.3.4 "Desafios e soluções adotadas"): evita cadastros
 * duplicados alertando o usuário quando um item de nome/descrição
 * semelhante já foi registrado no sistema.
 */
class ItemMatchService
{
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

        $termo = Busca::escapar($texto);

        $casaNoNome = function ($query) use ($termo) {
            Busca::like($query, 'nome', "{$termo}%");
            Busca::like($query, 'nome', "% {$termo}%", 'or');
        };

        // Primeiro tenta achar pelo nome; só usa a descrição como critério
        // secundário se nenhum item tiver esse termo no nome.
        $porNome = Item::query()->where($casaNoNome);

        if ($porNome->clone()->exists()) {
            return $porNome->latest('data_ocorrencia')->limit($limite)
                ->get(['id', 'nome', 'status', 'local', 'data_ocorrencia']);
        }

        return Item::query()
            ->where(function ($query) use ($termo, $casaNoNome) {
                $query->where($casaNoNome);
                Busca::like($query, 'descricao', "{$termo}%", 'or');
                Busca::like($query, 'descricao', "% {$termo}%", 'or');
            })
            ->latest('data_ocorrencia')
            ->limit($limite)
            ->get(['id', 'nome', 'status', 'local', 'data_ocorrencia']);
    }
}
