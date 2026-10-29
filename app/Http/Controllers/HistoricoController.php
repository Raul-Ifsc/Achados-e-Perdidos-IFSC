<?php

namespace App\Http\Controllers;

use App\Models\HistoricoItem;
use Illuminate\Http\Request;

/**
 * Histórico geral de ações do sistema (visão central de todos os
 * historico_itens, não só de um item específico). Exclusivo do
 * perfil Servidor (ver rota).
 */
class HistoricoController extends Controller
{
    public function index(Request $request)
    {
        $tipoEvento = $request->query('tipo');

        $eventos = HistoricoItem::query()
            ->with('item')
            ->when($tipoEvento, fn ($q) => $q->where('tipo_evento', $tipoEvento))
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        $tiposDisponiveis = [
            'cadastro' => 'Cadastro',
            'status_encontrado' => 'Status: Encontrado',
            'mudanca_status' => 'Mudança de status',
            'reivindicacao_aprovada' => 'Reivindicação aprovada',
            'dono_definido' => 'Dono definido manualmente',
        ];

        return view('historico.index', [
            'eventos' => $eventos,
            'tipoSelecionado' => $tipoEvento,
            'tiposDisponiveis' => $tiposDisponiveis,
        ]);
    }
}
