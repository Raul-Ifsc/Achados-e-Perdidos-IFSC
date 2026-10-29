@extends('layouts.app')

@section('titulo', 'Histórico de Ações')
@section('subtitulo', 'Histórico de Ações')

@section('conteudo')
<div class="panel">
  <div class="panel__head">
    <span class="panel__title">{{ $eventos->total() }} {{ $eventos->total() == 1 ? 'evento' : 'eventos' }}</span>
    <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">
      <a href="{{ route('historico.index') }}" class="btn btn-sm {{ ! $tipoSelecionado ? 'btn-primary' : '' }}">Todos</a>
      @foreach ($tiposDisponiveis as $valor => $rotulo)
        <a href="{{ route('historico.index', ['tipo' => $valor]) }}"
           class="btn btn-sm {{ $tipoSelecionado === $valor ? 'btn-primary' : '' }}">{{ $rotulo }}</a>
      @endforeach
    </div>
  </div>

  <div class="panel__body">
    @if ($eventos->isEmpty())
      <div class="empty-state">
        <div class="empty-state__icon">📋</div>
        <div class="empty-state__text">Nenhum evento registrado ainda.</div>
      </div>
    @else
      <div class="timeline" style="margin-top:0">
        @foreach ($eventos as $evento)
          <div class="tl-item">
            <div class="tl-dot">✦</div>
            <div class="tl-content">
              <div class="tl-date">{{ $evento->created_at->format('d/m/Y H:i') }}</div>
              <div class="tl-desc">
                @if ($evento->item)
                  <a href="{{ route('itens.show', $evento->item) }}">{{ $evento->item->nome }}</a> —
                @endif
                {{ $evento->descricao }}
              </div>
            </div>
          </div>
        @endforeach
      </div>
    @endif
  </div>
</div>

<div style="margin-top:12px">{{ $eventos->links() }}</div>
@endsection
