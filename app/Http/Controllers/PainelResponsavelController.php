<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Área do próprio Responsável: visualizar os alunos pelos quais responde.
 * Exclusivo do perfil Responsável (ver rota).
 */
class PainelResponsavelController extends Controller
{
    public function meusAlunos(Request $request)
    {
        $alunos = $request->user()
            ->alunosVinculados()
            ->withCount(['itensCadastrados', 'reivindicacoes'])
            ->orderBy('nome')
            ->get();

        return view('responsaveis.meus-alunos', ['alunos' => $alunos]);
    }
}
