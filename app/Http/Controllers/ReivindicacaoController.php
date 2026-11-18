<?php

namespace App\Http\Controllers;

use App\Enums\StatusItem;
use App\Enums\StatusReivindicacao;
use App\Models\Item;
use App\Models\Reivindicacao;
use App\Services\ReivindicacaoService;
use App\Support\Avisos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Fluxo de reivindicação ("É meu"): justificativa do aluno e decisão do servidor. */
class ReivindicacaoController extends Controller
{
    public function store(Request $request, Item $item)
    {
        abort_if($request->user()->isServidor(), 403, 'Reivindicações são exclusivas do perfil Aluno.');

        $request->validate([
            'justificativa' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'justificativa.required' => 'Descreva um detalhe que prove que o item é seu.',
            'justificativa.min' => 'Descreva com mais detalhes (mínimo de 10 caracteres).',
        ]);

        $reivindicacao = DB::transaction(function () use ($request, $item) {
            // Bloqueia o item para que dois envios simultâneos não passem juntos pelas regras.
            $item = Item::whereKey($item->id)->lockForUpdate()->firstOrFail();

            if ($item->status !== StatusItem::ENCONTRADO || $item->dono_id) {
                $this->bloquear('Este item não está disponível para reivindicação.');
            }

            $jaPendente = $item->reivindicacoes()
                ->where('aluno_id', $request->user()->id)
                ->where('status', StatusReivindicacao::PENDENTE)
                ->exists();

            if ($jaPendente) {
                $this->bloquear('Você já tem uma reivindicação aguardando resposta neste item.');
            }

            return $item->reivindicacoes()->create([
                'aluno_id' => $request->user()->id,
                'justificativa' => $request->input('justificativa'),
            ]);
        });

        if ($servidor = $item->itemEncontrado?->responsavel) {
            Avisos::usuario(
                $servidor,
                'Nova reivindicação',
                "Há uma nova reivindicação aguardando análise no item \"{$item->nome}\".",
                route('itens.show', $item),
            );
        }

        return back()->with('sucesso', 'Seu interesse foi registrado e enviado para análise da secretaria. Você será avisado sobre o resultado.');
    }

    public function aprovar(Reivindicacao $reivindicacao, ReivindicacaoService $service)
    {
        DB::transaction(function () use ($reivindicacao, $service) {
            $item = Item::whereKey($reivindicacao->item_id)->lockForUpdate()->firstOrFail();
            $reivindicacao->refresh();

            if ($reivindicacao->status !== StatusReivindicacao::PENDENTE || $item->status !== StatusItem::ENCONTRADO || $item->dono_id) {
                $this->bloquear('Esta reivindicação não pode mais ser aprovada.');
            }

            $reivindicacao->update(['status' => StatusReivindicacao::APROVADA]);
            $item->update(['dono_id' => $reivindicacao->aluno_id]);
            $item->registrarHistorico('reivindicacao_aprovada', "Reivindicação de {$reivindicacao->aluno->nome} aprovada");

            $service->encerrarPendentes($item, $reivindicacao);
        });

        $item = $reivindicacao->item;
        $aluno = $reivindicacao->aluno;
        $local = $item->itemEncontrado?->local_guarda;

        Avisos::aluno(
            $aluno,
            'Reivindicação aprovada',
            "Sua reivindicação sobre \"{$item->nome}\" foi aprovada. Retire o item em: {$local}.",
            "A reivindicação de {$aluno->nome} sobre \"{$item->nome}\" foi aprovada. O item pode ser retirado em: {$local}.",
            route('itens.show', $item),
        );

        return back()->with('sucesso', "Reivindicação aprovada. {$aluno->nome} foi avisado(a).");
    }

    public function recusar(Reivindicacao $reivindicacao)
    {
        if ($reivindicacao->status !== StatusReivindicacao::PENDENTE) {
            return back()->withErrors(['reivindicacao' => 'Esta reivindicação já foi respondida.']);
        }

        $reivindicacao->update(['status' => StatusReivindicacao::RECUSADA]);

        $item = $reivindicacao->item;
        $aluno = $reivindicacao->aluno;

        Avisos::aluno(
            $aluno,
            'Reivindicação recusada',
            "Sua reivindicação sobre \"{$item->nome}\" foi recusada. Você pode enviar uma nova, com mais detalhes.",
            "A reivindicação de {$aluno->nome} sobre \"{$item->nome}\" foi recusada.",
            route('itens.show', $item),
        );

        return back()->with('sucesso', 'Reivindicação recusada. O aluno foi avisado.');
    }

    private function bloquear(string $mensagem): never
    {
        throw ValidationException::withMessages(['reivindicacao' => $mensagem]);
    }
}
