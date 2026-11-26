@extends('layouts.app')

@section('titulo', 'Buscar Item')
@section('subtitulo', 'Buscar Item')

@section('conteudo')
<div class="layout-sidebar">

  <aside>
    <div class="panel">
      <div class="panel__head"><span class="panel__title">Filtros</span></div>
      <div class="panel__body">
        <form method="GET" action="{{ route('itens.index') }}">
          <div class="search-group">
            <input class="search-input" type="text" name="descricao" value="{{ $filtros['descricao'] ?? '' }}" placeholder="Descreva o item..." onkeydown="if(event.key==='Enter'){event.preventDefault();this.form.submit()}">
            <button class="search-btn" type="submit">Buscar</button>
          </div>

          <div class="filter-label">Status</div>
          <select class="filter-select" name="status" onchange="this.form.submit()">
            <option value="">Todos</option>
            @foreach ($statusOpcoes as $status)
              <option value="{{ $status->value }}" @selected(($filtros['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
            @endforeach
          </select>

          <div class="filter-label">Local da Perda</div>
          <select class="filter-select" name="local_perda" onchange="this.form.submit()">
            <option value="">Todos os locais</option>
            @foreach ($locais as $local)
              <option value="{{ $local }}" @selected(($filtros['local_perda'] ?? '') === $local)>{{ $local }}</option>
            @endforeach
          </select>

          <div class="filter-label">Data (a partir de)</div>
          <input class="filter-input" type="date" name="data" min="2000-01-01" max="{{ now()->format('Y-m-d') }}" value="{{ $filtros['data'] ?? '' }}" onchange="this.form.submit()">

          <a href="{{ route('itens.index') }}" class="filter-apply-btn" style="display:block;text-align:center;text-decoration:none">Limpar Filtros</a>
        </form>
      </div>
    </div>
  </aside>

  <main>
    <div class="panel">
      <div class="panel__head">
        <span class="panel__title">
          {{ $itens->total() }} {{ $itens->total() == 1 ? 'item encontrado' : 'itens encontrados' }}
        </span>
      </div>
      <div class="panel__body--flush">
        @forelse ($itens as $item)
          @php $souEuQueCadastrei = $item->usuario_id === auth()->id(); @endphp
          <div class="item-row {{ $souEuQueCadastrei ? 'mine' : '' }}">
            <div class="item-thumb">
              @if ($item->fotos->isNotEmpty())
                <img src="{{ route('fotos.show', $item->fotos->first()->caminho) }}" alt="{{ $item->nome }}"
                     style="width:100%;height:100%;object-fit:cover;border-radius:inherit">
              @else
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="color:var(--hint)"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
              @endif
            </div>
            <div class="item-info">
              <div class="item-title">
                {{ $item->nome }}
                @if ($souEuQueCadastrei)<span class="mine-tag">Seu Post</span>@endif
              </div>
              <div class="item-meta">
                <span>{{ $item->local ?? '—' }}</span><span class="item-meta-sep">·</span>
                <span>{{ $item->data_ocorrencia->format('d/m/Y H:i') }}</span>
              </div>
            </div>
            <div class="item-right">
              <span class="badge {{ $item->status->badgeClass() }}">{{ $item->status->label() }}</span>
              <a class="btn btn-sm" href="{{ route('itens.show', $item) }}">Detalhes</a>
              @if (auth()->user()->isServidor())
                <a class="btn btn-sm" href="{{ route('itens.edit', $item) }}">Editar</a>
              @elseif ($item->status->value === 'encontrado' && ! $item->dono_id)
                <a class="btn btn-sm btn-outline-green" href="{{ route('itens.show', $item) }}#reivindicar">É meu</a>
              @endif
            </div>
          </div>
        @empty
          <div class="empty-state">
            <div class="empty-state__icon"></div>
            <div class="empty-state__text">Nenhum item encontrado com esses filtros.</div>
          </div>
        @endforelse
      </div>
    </div>

    <div style="margin-top:12px">{{ $itens->links() }}</div>
  </main>

</div>
@endsection
