<?php

namespace App\Services;

use App\Enums\StatusReivindicacao;
use App\Models\Item;
use App\Models\Reivindicacao;
use App\Support\Avisos;

class ReivindicacaoService
{
    /**
     * Recusa as reivindicações pendentes do item (exceto $exceto) quando ele
     * já teve destino definido, e avisa os alunos.
     */
    public function encerrarPendentes(Item $item, ?Reivindicacao $exceto = null): void
    {
        $pendentes = $item->reivindicacoes()
            ->with('aluno.responsaveisVinculados')
            ->where('status', StatusReivindicacao::PENDENTE)
            ->when($exceto, fn ($q) => $q->whereKeyNot($exceto->id))
            ->get();

        foreach ($pendentes as $reivindicacao) {
            $reivindicacao->update(['status' => StatusReivindicacao::RECUSADA]);

            Avisos::aluno(
                $reivindicacao->aluno,
                'Reivindicação encerrada',
                "Sua reivindicação sobre \"{$item->nome}\" foi encerrada porque o item já teve destino definido.",
                "A reivindicação de {$reivindicacao->aluno->nome} sobre \"{$item->nome}\" foi encerrada porque o item já teve destino definido.",
                route('itens.show', $item),
            );
        }
    }
}
