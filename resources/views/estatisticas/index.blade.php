@extends('layouts.app')

@section('titulo', 'Estatísticas')
@section('subtitulo', 'Estatísticas')
@section('voltar', route('itens.index'))

@section('conteudo')
@php
  $cores = ['perdidos' => 'amber', 'encontrados' => 'green', 'devolvidos' => 'blue', 'doados' => 'purple'];
  $totalPeriodo = fn ($valores) => array_sum($valores);
@endphp

{{-- Situação atual de todos os itens --}}
<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-card__label">Total de itens</div>
    <div class="stat-card__value">{{ $atuais['total'] }}</div>
  </div>
  <div class="stat-card stat-card--amber">
    <div class="stat-card__label">Perdidos</div>
    <div class="stat-card__value">{{ $atuais['perdido'] }}</div>
    <div class="stat-card__hint">ainda não encontrados</div>
  </div>
  <div class="stat-card stat-card--green">
    <div class="stat-card__label">Encontrados</div>
    <div class="stat-card__value">{{ $atuais['encontrado'] }}</div>
    <div class="stat-card__hint">em custódia agora</div>
  </div>
  <div class="stat-card stat-card--blue">
    <div class="stat-card__label">Devolvidos</div>
    <div class="stat-card__value">{{ $atuais['devolvido'] }}</div>
    <div class="stat-card__hint">voltaram ao dono</div>
  </div>
  <div class="stat-card stat-card--purple">
    <div class="stat-card__label">Doados/Descartados</div>
    <div class="stat-card__value">{{ $atuais['doado'] }}</div>
    <div class="stat-card__hint">não retirados no prazo</div>
  </div>
</div>

{{-- Movimentação por mês --}}
<div class="panel" style="margin-top:16px">
  <div class="panel__head">
    <span class="panel__title">Movimentação por mês</span>
    <div class="periodo">
      @foreach ($periodos as $p)
        <a href="{{ route('estatisticas', ['meses' => $p]) }}" class="btn btn-sm {{ $qtdMeses === $p ? 'btn-primary' : '' }}">{{ $p }} meses</a>
      @endforeach
    </div>
  </div>
  <div class="panel__body">
    <div class="chart-legend">
      @foreach ($series as $chave => $serie)
        <span class="chart-legend__item"><i class="chart-legend__dot chart-legend__dot--{{ $cores[$chave] }}"></i>{{ $serie['rotulo'] }} <strong>({{ $totalPeriodo($serie['valores']) }})</strong></span>
      @endforeach
    </div>

    @if ($maximo === 0)
      <div class="empty-state"><div class="empty-state__text">Nenhuma movimentação nos últimos {{ $qtdMeses }} meses.</div></div>
    @else
      <div class="chart-scroll">
        <div class="chart" style="min-width: {{ $meses->count() * 64 }}px" role="img"
             aria-label="Gráfico de barras com itens perdidos, encontrados, devolvidos e doados ou descartados por mês">
          @foreach ($meses as $i => $mes)
            <div class="chart__col">
              <div class="chart__bars">
                @foreach ($series as $chave => $serie)
                  @php $valor = $serie['valores'][$i]; @endphp
                  <div class="chart__bar chart__bar--{{ $cores[$chave] }}"
                       style="height: {{ $valor > 0 ? max(3, round($valor / $maximo * 100)) : 0 }}%"
                       title="{{ $serie['rotulo'] }} em {{ $mes['rotulo'] }}: {{ $valor }}">
                    @if ($valor > 0)<span class="chart__val">{{ $valor }}</span>@endif
                  </div>
                @endforeach
              </div>
              <div class="chart__label">{{ $mes['rotulo'] }}</div>
            </div>
          @endforeach
        </div>
      </div>
    @endif

    <div class="table-scroll" style="margin-top:14px">
      <table class="tabela">
        <thead>
          <tr>
            <th>Mês</th>
            @foreach ($series as $chave => $serie)<th>{{ $serie['rotulo'] }}</th>@endforeach
          </tr>
        </thead>
        <tbody>
          @foreach ($meses->reverse() as $i => $mes)
            <tr>
              <td>{{ $mes['rotulo'] }}</td>
              @foreach ($series as $serie)<td>{{ $serie['valores'][$i] }}</td>@endforeach
            </tr>
          @endforeach
        </tbody>
        <tfoot>
          <tr>
            <td>Total</td>
            @foreach ($series as $serie)<td>{{ $totalPeriodo($serie['valores']) }}</td>@endforeach
          </tr>
        </tfoot>
      </table>
    </div>
    <div class="field-hint" style="margin-top:8px">
      Perdidos = itens registrados como perdidos no mês. Encontrados = itens que passaram a ficar sob custódia no mês.
      Devolvidos e doados/descartados = itens que receberam esse status no mês.
    </div>
  </div>
</div>

<div class="stat-two">
  {{-- Indicadores --}}
  <div class="panel">
    <div class="panel__head"><span class="panel__title">Indicadores</span></div>
    <div class="panel__body">
      <dl class="indicadores">
        <div>
          <dt>Taxa de devolução</dt>
          <dd>{{ $taxaDevolucao === null ? '—' : $taxaDevolucao.'%' }}</dd>
          <small>dos itens já encontrados, quantos voltaram ao dono</small>
        </div>
        <div>
          <dt>Tempo médio até a devolução</dt>
          <dd>{{ $mediaDiasAteDevolucao === null ? '—' : $mediaDiasAteDevolucao.($mediaDiasAteDevolucao === 1 ? ' dia' : ' dias') }}</dd>
          <small>da entrada na custódia até a devolução</small>
        </div>
        <div>
          <dt>Prazo de doação vencido</dt>
          <dd>{{ $prazoVencido }}</dd>
          <small>itens encontrados que já podem ser doados/descartados
            @if ($prazoVencido > 0) · <a href="{{ route('itens.proximos-doacao') }}">ver lista</a> @endif</small>
        </div>
      </dl>
    </div>
  </div>

  {{-- Reivindicações --}}
  <div class="panel">
    <div class="panel__head"><span class="panel__title">Reivindicações ("É meu")</span></div>
    <div class="panel__body">
      <dl class="indicadores">
        <div><dt>Pendentes</dt><dd>{{ $reivindicacoes['pendente'] }}</dd><small>aguardando análise</small></div>
        <div><dt>Aprovadas</dt><dd>{{ $reivindicacoes['aprovada'] }}</dd><small>dono confirmado</small></div>
        <div><dt>Recusadas</dt><dd>{{ $reivindicacoes['recusada'] }}</dd><small>não comprovadas</small></div>
      </dl>
    </div>
  </div>
</div>

{{-- Locais --}}
<div class="panel" style="margin-top:16px">
  <div class="panel__head"><span class="panel__title">Locais com mais ocorrências (últimos {{ $qtdMeses }} meses)</span></div>
  <div class="panel__body">
    @forelse ($locais as $local)
      @php $maiorLocal = $locais->first()->total; @endphp
      <div class="hbar">
        <div class="hbar__label">{{ $local->local }}</div>
        <div class="hbar__track"><div class="hbar__fill" style="width: {{ round($local->total / $maiorLocal * 100) }}%"></div></div>
        <div class="hbar__value">{{ $local->total }}</div>
      </div>
    @empty
      <div class="empty-state"><div class="empty-state__text">Nenhum item com local informado no período.</div></div>
    @endforelse
  </div>
</div>
@endsection
