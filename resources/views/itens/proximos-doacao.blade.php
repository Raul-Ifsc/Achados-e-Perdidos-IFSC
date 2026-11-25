@extends('layouts.app')

@section('titulo', 'Itens Próximos da Doação')
@section('subtitulo', 'Itens Próximos da Doação')
@section('voltar', route('itens.index'))

@section('conteudo')
<div class="info-note" style="margin-bottom:14px">
  <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" style="flex-shrink:0;margin-top:1px"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg>
  <span>
    Itens com status <strong>Encontrado</strong>, ordenados pelos que estão mais perto do fim do prazo.
    Cada item tem o prazo definido no cadastro (padrão: {{ $prazoPadrao }} meses). Passado o prazo sem reivindicação aprovada, já podem ser doados/descartados.
  </span>
</div>

<div class="panel">
  <div class="panel__head">
    <span class="panel__title">{{ $itens->count() }} {{ $itens->count() == 1 ? 'item em custódia' : 'itens em custódia' }}</span>
  </div>
  <div class="panel__body--flush">
    @forelse ($itens as $item)
      @php $podeDoar = $item->dias_restantes_doacao <= 0; @endphp
      <div class="item-row {{ $podeDoar ? 'mine' : '' }}" style="{{ $podeDoar ? 'border-left-color: var(--red, #C8202A)' : '' }}">
        <div class="item-thumb">
          @if ($item->fotos->isNotEmpty())
            <img src="{{ route('fotos.show', $item->fotos->first()->caminho) }}" alt="{{ $item->nome }}"
                 style="width:100%;height:100%;object-fit:cover;border-radius:inherit">
          @else
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="color:var(--hint)"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
          @endif
        </div>
        <div class="item-info">
          <div class="item-title">{{ $item->nome }}</div>
          <div class="item-meta">
            <span>{{ $item->itemEncontrado->local_guarda ?? $item->local ?? '—' }}</span>
            <span class="item-meta-sep">·</span>
            <span>Sob custódia desde {{ $item->inicio_custodia->format('d/m/Y') }}</span>
            <span class="item-meta-sep">·</span>
            <span>{{ $item->dias_em_custodia }} {{ $item->dias_em_custodia == 1 ? 'dia' : 'dias' }} em custódia</span>
          </div>
        </div>
        <div class="item-right">
          @if ($podeDoar)
            <span class="badge badge-donated">Pode doar/descartar</span>
          @else
            <span class="badge badge-lost">Faltam {{ $item->dias_restantes_doacao }} {{ $item->dias_restantes_doacao == 1 ? 'dia' : 'dias' }}</span>
          @endif
          <a class="btn btn-sm" href="{{ route('itens.show', $item) }}">Detalhes</a>
          <form method="POST" action="{{ route('itens.marcar-doado', $item) }}"
                onsubmit="return confirm('Marcar \'{{ $item->nome }}\' como doado/descartado? Esta ação é definitiva.');" style="display:inline">
            @csrf
            <button type="submit" class="btn btn-sm {{ $podeDoar ? 'btn-primary' : '' }}">Doar/descartar</button>
          </form>
        </div>
      </div>
    @empty
      <div class="empty-state">
        <div class="empty-state__icon"></div>
        <div class="empty-state__text">Nenhum item com status Encontrado no momento.</div>
      </div>
    @endforelse
  </div>
</div>
@endsection
