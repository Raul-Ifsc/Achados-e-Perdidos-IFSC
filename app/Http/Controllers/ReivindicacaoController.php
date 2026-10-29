<?php

namespace App\Http\Controllers;

use App\Enums\StatusReivindicacao;
use App\Enums\TipoUsuario;
use App\Mail\ItemEncontradoMail;
use App\Mail\ReivindicacaoDecididaMail;
use App\Mail\ReivindicacaoRecebidaMail;
use App\Models\Item;
use App\Models\Reivindicacao;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/**
 * Fluxo de reivindicação e devolução ("É meu"), com etapa antifraude
 * (justificativa comprobatória) e decisão final do servidor responsável.
 */
class ReivindicacaoController extends Controller
{
    /** Aluno registra o interesse ("É meu") em um item encontrado. */
    public function store(Request $request, Item $item)
    {
        abort_if($request->user()->isServidor(), 403, 'Reivindicações são exclusivas do perfil Aluno.');

        $request->validate([
            'justificativa' => ['required', 'string', 'max:1000'],
        ], [
            'justificativa.required' => 'Descreva um detalhe que prove que o item é seu.',
        ]);

        $reivindicacao = $item->reivindicacoes()->create([
            'aluno_id' => $request->user()->id,
            'justificativa' => $request->input('justificativa'),
        ]);

        if ($responsavel = $item->itemEncontrado?->responsavel) {
            Mail::to($responsavel->email)->queue(new ReivindicacaoRecebidaMail($reivindicacao));
        }

        return back()->with('sucesso', 'Seu interesse foi registrado e enviado para análise da secretaria. Você será notificado por e-mail institucional sobre o resultado.');
    }

    /** Servidor aprova uma reivindicação: define o dono e notifica o aluno. */
    public function aprovar(Reivindicacao $reivindicacao)
    {
        $reivindicacao->update(['status' => StatusReivindicacao::APROVADA]);
        $reivindicacao->item->update(['dono_id' => $reivindicacao->aluno_id]);
        $reivindicacao->item->registrarHistorico(
            'reivindicacao_aprovada',
            "Reivindicação de {$reivindicacao->aluno->nome} aprovada"
        );

        Mail::to($reivindicacao->aluno->email)->queue(new ReivindicacaoDecididaMail($reivindicacao));

        return back()->with('sucesso', "Aprovado! {$reivindicacao->aluno->nome} foi definido como dono e será notificado por e-mail.");
    }

    /** Servidor recusa uma reivindicação. */
    public function recusar(Reivindicacao $reivindicacao)
    {
        $reivindicacao->update(['status' => StatusReivindicacao::RECUSADA]);

        Mail::to($reivindicacao->aluno->email)->queue(new ReivindicacaoDecididaMail($reivindicacao));

        return back()->with('sucesso', 'Reivindicação recusada. O aluno será notificado.');
    }

    /** Servidor define o dono manualmente, escolhendo o aluno no pop-up de pesquisa. */
    public function definirDono(Request $request, Item $item)
    {
        $request->validate([
            'aluno_id' => ['required', 'uuid', 'exists:usuarios,id'],
        ], [
            'aluno_id.required' => 'Selecione o aluno que será o dono do item.',
        ]);

        $aluno = User::where('id', $request->input('aluno_id'))
            ->where('tipo', TipoUsuario::ALUNO)
            ->first();

        if (! $aluno) {
            return back()->withErrors(['aluno_id' => 'Aluno inválido.']);
        }

        $item->update(['dono_id' => $aluno->id]);
        $item->registrarHistorico('dono_definido', "Dono definido manualmente: {$aluno->nome}");

        Mail::to($aluno->email)->queue(new ItemEncontradoMail($item));

        return back()->with('sucesso', "Dono definido: {$aluno->nome}. O aluno será notificado.");
    }
}
