@extends('layouts.app')

@section('titulo', 'Meus Alunos')
@section('subtitulo', 'Meus Alunos')

@section('conteudo')
<div class="panel">
  <div class="panel__head">
    <span class="panel__title">{{ $alunos->count() }} {{ $alunos->count() == 1 ? 'aluno vinculado' : 'alunos vinculados' }}</span>
  </div>

  <div class="panel__body--flush">
    @forelse ($alunos as $aluno)
      <div class="item-row">
        <div class="item-thumb" style="width:36px;height:36px;font-size:14px;font-weight:700">
          {{ collect(explode(' ', $aluno->nome))->map(fn($n) => mb_substr($n, 0, 1))->take(2)->implode('') }}
        </div>
        <div class="item-info">
          <div class="item-title">{{ $aluno->nome }}</div>
          <div class="item-meta">
            <span>{{ $aluno->email }}</span>
            @if ($aluno->matricula)
              <span class="item-meta-sep">·</span><span>Matrícula: {{ $aluno->matricula }}</span>
            @endif
            <span class="item-meta-sep">·</span>
            <span>{{ $aluno->itens_cadastrados_count }} {{ $aluno->itens_cadastrados_count == 1 ? 'item cadastrado' : 'itens cadastrados' }}</span>
            <span class="item-meta-sep">·</span>
            <span>{{ $aluno->reivindicacoes_count }} {{ $aluno->reivindicacoes_count == 1 ? 'reivindicação' : 'reivindicações' }}</span>
          </div>
        </div>
      </div>
    @empty
      <div class="empty-state">
        <div class="empty-state__icon">🧑‍🎓</div>
        <div class="empty-state__text">Nenhum aluno vinculado à sua conta ainda.</div>
      </div>
    @endforelse
  </div>
</div>

<div class="info-note" style="margin-top:12px">
  <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" style="flex-shrink:0;margin-top:1px"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg>
  <span>O vínculo entre você e os alunos listados aqui é cadastrado pela secretaria. Se faltar algum aluno, procure o Servidor responsável.</span>
</div>
@endsection
