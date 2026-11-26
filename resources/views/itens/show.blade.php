@extends('layouts.app')

@section('titulo', $item->nome)
@section('subtitulo', 'Detalhes do Item')
@section('voltar', $voltar)

@section('conteudo')
@php
  $ehServidor = auth()->user()->isServidor();
  $ehResponsavel = auth()->user()->isResponsavel();
  $ehAluno = auth()->user()->isAluno();
  // Aluno reivindica por si; responsável, por um dos alunos vinculados a ele.
  $idsRepresentados = $ehResponsavel ? $alunosVinculados->pluck('id') : collect([auth()->id()]);
  $minhasPendentes = $item->reivindicacoes->filter(fn ($r) => $idsRepresentados->contains($r->aluno_id) && $r->status->value === 'pendente');
  $alunosDisponiveis = $ehResponsavel
      ? $alunosVinculados->reject(fn ($a) => $minhasPendentes->contains('aluno_id', $a->id))
      : collect();
  $pendentes = $item->reivindicacoes->filter(fn ($r) => $r->status->value === 'pendente')->count();
  $encontrado = $item->status->value === 'encontrado';
  $perdido = $item->status->value === 'perdido';
  $custodia = $encontrado ? $item->itemEncontrado : null;
  $semDono = $encontrado && ! $item->dono_id;
  $podeReivindicar = ! $ehServidor && $semDono
      && ($ehResponsavel ? $alunosDisponiveis->isNotEmpty() : $minhasPendentes->isEmpty());
  $donoRepresentado = $encontrado && $item->dono_id && $idsRepresentados->contains($item->dono_id) && ! $ehServidor;
@endphp

<div class="panel">
  <div class="panel__head">
    <span class="panel__title">{{ $item->nome }}</span>
    @if ($ehServidor && ! $item->status->finalizado())
      <a href="{{ route('itens.edit', $item) }}" class="btn btn-sm">Editar</a>
    @endif
  </div>
  <div class="panel__body">

    {{-- Ações: cada uma abre um pop-up (histórico, reivindicações, devolução, doação/descarte, "É meu") --}}
    <div class="action-bar">
      <button type="button" class="btn" data-modal-open="#modal-historico">
        Histórico de movimentação <span class="btn-count">{{ $item->historico->count() }}</span>
      </button>

      @if ($ehServidor)
        <button type="button" class="btn" data-modal-open="#modal-reivindicacoes">
          Reivindicações <span class="btn-count {{ $pendentes > 0 ? 'alert' : '' }}">{{ $item->reivindicacoes->count() }}</span>
        </button>
        @if ($encontrado)
          <button type="button" class="btn"
                  data-picker
                  data-picker-url="{{ route('usuarios.index', ['modo' => 'selecao', 'tipo' => 'aluno']) }}"
                  data-picker-multiple="false"
                  data-picker-form="#form-devolver"
                  data-picker-title="Quem retirou o item?"
                  data-picker-confirm-label="Devolver item">
            Devolver item
          </button>
          <button type="button" class="btn" data-modal-open="#modal-doar">Doar/descartar item</button>
        @elseif ($perdido)
          <button type="button" class="btn" data-modal-open="#modal-encontrado">Item encontrado</button>
        @endif
      @endif

      @if ($podeReivindicar)
        <button type="button" class="btn btn-primary" data-modal-open="#modal-eumeu">É meu</button>
      @endif
    </div>

    @if (! $ehServidor)
      @foreach ($minhasPendentes as $minhaPendente)
        <div class="info-note" style="margin-bottom:14px">
          <span>
            @if ($ehResponsavel)
              Você registrou interesse neste item em nome de {{ $minhaPendente->aluno->nome }} em {{ $minhaPendente->created_at->format('d/m/Y H:i') }}. Aguardando resposta da secretaria.
            @else
              Você registrou interesse neste item em {{ $minhaPendente->created_at->format('d/m/Y H:i') }}. Aguardando resposta da secretaria.
            @endif
          </span>
        </div>
      @endforeach

      @if ($ehResponsavel && $semDono && $alunosVinculados->isEmpty())
        <div class="info-note amber" style="margin-bottom:14px">
          <span>Você não tem alunos vinculados à sua conta, por isso não pode reivindicar itens. Procure a secretaria.</span>
        </div>
      @endif

      @if ($donoRepresentado)
        <div class="info-note green" style="margin-bottom:14px">
          <span>
            Este item já está atribuído {{ $ehResponsavel ? 'a um aluno vinculado a você' : 'a você' }}.
            @if ($item->itemEncontrado) Retire-o em: {{ $item->itemEncontrado->local_guarda }}. @endif
          </span>
        </div>
      @endif
    @endif

    @if ($item->fotos->isNotEmpty())
      <div id="carrossel-fotos" style="margin-bottom:16px" data-index="0">
        <div class="detail-carousel" style="position:relative;padding:0;overflow:hidden">
          @foreach ($item->fotos as $foto)
            <img src="{{ route('fotos.show', $foto->caminho) }}" alt="Foto {{ $loop->iteration }} de {{ $item->nome }}"
                 class="carrossel-slide" data-slide="{{ $loop->index }}"
                 style="width:100%;height:100%;object-fit:contain;display:{{ $loop->first ? 'block' : 'none' }}">
          @endforeach

          @if ($item->fotos->count() > 1)
            <button type="button" id="carrossel-prev" aria-label="Foto anterior"
                    style="position:absolute;left:8px;top:50%;transform:translateY(-50%);background:#fff;border:1px solid var(--border);border-radius:50%;width:30px;height:30px;cursor:pointer">‹</button>
            <button type="button" id="carrossel-next" aria-label="Próxima foto"
                    style="position:absolute;right:8px;top:50%;transform:translateY(-50%);background:#fff;border:1px solid var(--border);border-radius:50%;width:30px;height:30px;cursor:pointer">›</button>
          @endif
        </div>

        @if ($item->fotos->count() > 1)
          <div style="display:flex;gap:6px;justify-content:center;margin-top:8px">
            @foreach ($item->fotos as $foto)
              <button type="button" class="carrossel-dot" data-slide="{{ $loop->index }}"
                      style="width:8px;height:8px;border-radius:50%;border:none;cursor:pointer;background:{{ $loop->first ? 'var(--green)' : 'var(--border)' }}"></button>
            @endforeach
          </div>
        @endif
      </div>
    @else
      <div class="detail-carousel" style="display:flex;align-items:center;justify-content:center;padding:20px 0">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="color:var(--hint)"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
      </div>
    @endif

    <div class="detail-grid">
      <div class="detail-field full" style="grid-column:1/-1">
        <div class="detail-field__label">Status Atual</div>
        <div class="detail-field__value"><span class="badge {{ $item->status->badgeClass() }}">{{ $item->status->label() }}</span></div>
      </div>
      <div class="detail-field full" style="grid-column:1/-1">
        <div class="detail-field__label">Descrição</div>
        <div class="detail-field__value">{{ $item->descricao }}</div>
      </div>
      <div class="detail-field"><div class="detail-field__label">Local</div><div class="detail-field__value">{{ $item->local ?? '—' }}</div></div>
      <div class="detail-field"><div class="detail-field__label">Data / Hora</div><div class="detail-field__value">{{ $item->data_ocorrencia->format('d/m/Y H:i') }}</div></div>

      @if ($item->status->value === 'encontrado' && $item->itemEncontrado)
        <div class="detail-field"><div class="detail-field__label">Local de Guarda</div><div class="detail-field__value">{{ $item->itemEncontrado->local_guarda }}</div></div>
        <div class="detail-field"><div class="detail-field__label">Servidor Responsável</div><div class="detail-field__value">{{ $item->itemEncontrado->responsavel->nome }}</div></div>
        @if (! $item->itemEncontrado->achadoNoCadastro())
          <div class="detail-field"><div class="detail-field__label">Encontrado em</div><div class="detail-field__value">{{ $item->itemEncontrado->encontrado_em->format('d/m/Y H:i') }}</div></div>
        @endif
        <div class="detail-field"><div class="detail-field__label">Dias em Custódia</div><div class="detail-field__value">{{ $item->itemEncontrado->diasEmCustodia() }} dias</div></div>
        <div class="detail-field"><div class="detail-field__label">Dias Restantes para Doação</div><div class="detail-field__value">{{ max(0, (int) now()->diffInDays($item->itemEncontrado->limiteDoacao(), false)) }} dias</div></div>
        @php $meses = $item->itemEncontrado->meses_para_doacao ?: 6; @endphp
        <div class="detail-field"><div class="detail-field__label">Prazo para doação/descarte</div><div class="detail-field__value">{{ $meses }} {{ $meses === 1 ? 'mês' : 'meses' }} (até {{ $item->itemEncontrado->limiteDoacao()->format('d/m/Y') }})</div></div>
      @endif

      @if ($item->status->value === 'devolvido' && $item->dono)
        <div class="detail-field full" style="grid-column:1/-1">
          <div class="detail-field__label">Dono do Item</div>
          <div class="detail-field__value">{{ auth()->user()->isServidor() ? $item->dono->nome : 'Devolvido ao proprietário' }}</div>
        </div>
      @endif

      <div class="detail-field full" style="grid-column:1/-1">
        <div class="detail-field__label">
          @if (auth()->user()->isServidor())
            Cadastrado por
          @elseif ($item->status->value === 'perdido')
            @if ($item->usuario_id === auth()->id())
              Cadastrado por você
            @else
              Cadastrado por aluno
            @endif
          @else
            Entregue por
          @endif
        </div>
        <div class="detail-field__value">
          @if (auth()->user()->isServidor())
            {{ $item->usuario->nome }} &lt;{{ $item->usuario->email }}&gt;
          @elseif ($item->status->value === 'perdido')
            @if ($item->usuario_id === auth()->id())
              Você cadastrou este item como perdido
            @else
              Cadastrado por outro aluno
            @endif
          @else
            {{ $item->usuario->nome }} ({{ $item->usuario->tipo->label() }})
            @if ($item->itemEncontrado) — {{ $item->itemEncontrado->local_guarda }} @endif
          @endif
        </div>
      </div>
    </div>

  </div>
</div>

{{-- Enviado pelo seletor de alunos (o pop-up preenche aluno_id e envia) --}}
@if ($ehServidor && $encontrado)
  <form id="form-devolver" method="POST" action="{{ route('itens.devolver', $item) }}" hidden>
    @csrf
    <input type="hidden" name="aluno_id" value="">
  </form>
@endif

<script>
(function(){
  var carrossel = document.getElementById('carrossel-fotos');
  if (!carrossel) return;

  var slides = carrossel.querySelectorAll('.carrossel-slide');
  var dots = carrossel.parentElement.querySelectorAll('.carrossel-dot');
  var indiceAtual = 0;

  function mostrar(indice) {
    indiceAtual = (indice + slides.length) % slides.length;
    slides.forEach(function(img){
      img.style.display = (parseInt(img.dataset.slide, 10) === indiceAtual) ? 'block' : 'none';
    });
    dots.forEach(function(dot){
      dot.style.background = (parseInt(dot.dataset.slide, 10) === indiceAtual) ? 'var(--green)' : 'var(--border)';
    });
  }

  var btnPrev = document.getElementById('carrossel-prev');
  var btnNext = document.getElementById('carrossel-next');
  if (btnPrev) btnPrev.addEventListener('click', function(){ mostrar(indiceAtual - 1); });
  if (btnNext) btnNext.addEventListener('click', function(){ mostrar(indiceAtual + 1); });
  dots.forEach(function(dot){
    dot.addEventListener('click', function(){ mostrar(parseInt(dot.dataset.slide, 10)); });
  });
})();
</script>
@endsection

@section('modais')
{{-- ============ Histórico de movimentação ============ --}}
<div class="modal-overlay" id="modal-historico" aria-hidden="true">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="historico-titulo">
    <div class="modal__head">
      <span class="modal__title" id="historico-titulo">Histórico de movimentação</span>
      <button type="button" class="modal__close" data-modal-close aria-label="Fechar">×</button>
    </div>
    <div class="modal__body">
      <div class="field-hint" style="margin:0 0 4px">{{ $item->nome }}</div>
      @if ($item->historico->isEmpty())
        <div class="empty-state"><div class="empty-state__text">Nenhuma movimentação registrada.</div></div>
      @else
        <div class="timeline">
          @foreach ($item->historico as $evento)
            <div class="tl-item">
              <div class="tl-dot">✦</div>
              <div class="tl-content">
                <div class="tl-date">{{ $evento->created_at->format('d/m/Y H:i') }}</div>
                <div class="tl-desc">{{ $evento->descricaoPara(auth()->user()) }}</div>
              </div>
            </div>
          @endforeach
        </div>
      @endif
    </div>
    <div class="modal__footer">
      <button type="button" class="btn" data-modal-close>Fechar</button>
    </div>
  </div>
</div>

@if ($ehServidor && $encontrado)
{{-- ============ Confirmação de doação ============ --}}
<div class="modal-overlay" id="modal-doar" aria-hidden="true">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="doar-titulo">
    <form method="POST" action="{{ route('itens.marcar-doado', $item) }}" style="display:flex;flex-direction:column;min-height:0">
      @csrf
      <div class="modal__head">
        <span class="modal__title" id="doar-titulo">Doar/descartar item</span>
        <button type="button" class="modal__close" data-modal-close aria-label="Fechar">×</button>
      </div>
      <div class="modal__body">
        <div class="info-note amber">
          <span>Esta ação é definitiva: depois de confirmar, o item não poderá mais ser alterado e as reivindicações pendentes serão encerradas.</span>
        </div>
      </div>
      <div class="modal__footer">
        <button type="button" class="btn" data-modal-close>Cancelar</button>
        <button type="submit" class="btn btn-primary">Confirmar</button>
      </div>
    </form>
  </div>
</div>
@endif

@if ($ehServidor && $perdido)
{{-- ============ Item encontrado (perdido -> sob custódia) ============ --}}
<div class="modal-overlay" id="modal-encontrado" aria-hidden="true"
     @if ($errors->has('meses_para_doacao')) data-abrir-ao-carregar @endif>
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="encontrado-titulo">
    <form method="POST" action="{{ route('itens.encontrado', $item) }}" style="display:flex;flex-direction:column;min-height:0">
      @csrf
      <div class="modal__head">
        <span class="modal__title" id="encontrado-titulo">Item encontrado</span>
        <button type="button" class="modal__close" data-modal-close aria-label="Fechar">×</button>
      </div>
      <div class="modal__body">
        <div class="info-note" style="margin-bottom:12px">
          <span>
            O item ficará sob custódia da Coordenadoria Pedagógica.
            @if ($item->usuario->isAluno()) O aluno que o cadastrou e seus responsáveis serão avisados, e o item passará a constar como dele. @endif
          </span>
        </div>
        <div class="form-group" style="margin-bottom:0">
          <label for="meses_para_doacao">Prazo para doação/descarte <span class="required">*</span></label>
          <div class="input-sufixo">
            <input type="number" id="meses_para_doacao" name="meses_para_doacao" min="1" max="24" step="1" inputmode="numeric"
                   value="{{ old('meses_para_doacao', 6) }}" required data-foco>
            <span>meses</span>
          </div>
          <div class="field-hint">Passado esse prazo sem retirada, o item poderá ser doado ou descartado.</div>
        </div>
      </div>
      <div class="modal__footer">
        <button type="button" class="btn" data-modal-close>Cancelar</button>
        <button type="submit" class="btn btn-primary">Confirmar</button>
      </div>
    </form>
  </div>
</div>
@endif

@if ($ehServidor)
{{-- ============ Reivindicações (só o Servidor) ============ --}}
<div class="modal-overlay" id="modal-reivindicacoes" aria-hidden="true">
  <div class="modal modal--lg" role="dialog" aria-modal="true" aria-labelledby="reivindicacoes-titulo">
    <div class="modal__head">
      <span class="modal__title" id="reivindicacoes-titulo">Reivindicações ({{ $item->reivindicacoes->count() }})</span>
      <button type="button" class="modal__close" data-modal-close aria-label="Fechar">×</button>
    </div>
    <div class="modal__body">
      @forelse ($item->reivindicacoes as $reivindicacao)
        <div class="claim-row">
          <div class="claim-avatar">
            {{ collect(explode(' ', $reivindicacao->aluno->nome))->map(fn($n) => mb_substr($n,0,1))->take(2)->implode('') }}
          </div>
          <div class="claim-info">
            <div class="claim-name">{{ $reivindicacao->aluno->nome }}</div>
            <div class="claim-text">{{ $reivindicacao->justificativa }}</div>
            <div style="margin-top:4px"><span class="badge">{{ $reivindicacao->status->label() }}</span></div>
          </div>
          @if ($reivindicacao->status->value === 'pendente')
            <div class="claim-actions">
              <form method="POST" action="{{ route('reivindicacoes.aprovar', $reivindicacao) }}">
                @csrf @method('PATCH')
                <button type="submit" class="btn btn-sm btn-primary">Aprovar</button>
              </form>
              <form method="POST" action="{{ route('reivindicacoes.recusar', $reivindicacao) }}">
                @csrf @method('PATCH')
                <button type="submit" class="btn btn-sm btn-danger">Recusar</button>
              </form>
            </div>
          @endif
        </div>
      @empty
        <div class="empty-state"><div class="empty-state__text">Nenhuma reivindicação registrada.</div></div>
      @endforelse
    </div>
    <div class="modal__footer">
      <button type="button" class="btn" data-modal-close>Fechar</button>
    </div>
  </div>
</div>
@endif

@if ($podeReivindicar)
{{-- ============ "É meu" (Aluno/Responsável) ============ --}}
<div class="modal-overlay" id="modal-eumeu" aria-hidden="true" data-hash="reivindicar"
     @if ($errors->has('justificativa') || $errors->has('aluno_id')) data-abrir-ao-carregar @endif>
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="eumeu-titulo">
    <form method="POST" action="{{ route('reivindicacoes.store', $item) }}" style="display:flex;flex-direction:column;min-height:0">
      @csrf
      <div class="modal__head">
        <span class="modal__title" id="eumeu-titulo">Registrar interesse - "É meu"</span>
        <button type="button" class="modal__close" data-modal-close aria-label="Fechar">×</button>
      </div>
      <div class="modal__body">
        <div class="info-note" style="margin-bottom:12px">
          <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" style="flex-shrink:0;margin-top:1px"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg>
          <span>Para fins de segurança (antifraude), descreva um detalhe que apenas o dono real saberia. {{ $ehResponsavel ? 'O nome do aluno' : 'Seu nome' }} ficará visível apenas para o servidor responsável.</span>
        </div>

        {{-- Erros de validação dentro do modal --}}
        @if ($errors->has('justificativa'))
          <div class="info-note red" style="margin-bottom:12px;background:var(--red-light);border-color:#E8B0B3;border-left-color:var(--red);color:var(--red)">
            <span>{{ $errors->first('justificativa') }}</span>
          </div>
        @endif
        @if ($errors->has('aluno_id'))
          <div class="info-note red" style="margin-bottom:12px;background:var(--red-light);border-color:#E8B0B3;border-left-color:var(--red);color:var(--red)">
            <span>{{ $errors->first('aluno_id') }}</span>
          </div>
        @endif

        @if ($ehResponsavel)
          <div class="form-group">
            <label for="aluno_id">Aluno <span class="required">*</span></label>
            <select id="aluno_id" name="aluno_id" required>
              <option value="">Selecione o aluno</option>
              @foreach ($alunosDisponiveis as $aluno)
                <option value="{{ $aluno->id }}" @selected(old('aluno_id') === $aluno->id)>{{ $aluno->nome }}@if ($aluno->matricula) ({{ $aluno->matricula }})@endif</option>
              @endforeach
            </select>
            <div class="field-hint">A reivindicação será registrada em nome do aluno escolhido.</div>
          </div>
        @endif
        <div class="form-group" style="margin-bottom:0">
          <label for="justificativa">{{ $ehResponsavel ? 'Prove que o item é do aluno' : 'Prove que o item é seu' }} <span class="required">*</span></label>
          <textarea id="justificativa" name="justificativa" rows="4" data-foco placeholder="Ex.: tem um adesivo de panda na tampa, a capa é de couro marrom desgastado no canto..." required minlength="10"></textarea>
        </div>
      </div>
      <div class="modal__footer">
        <button type="button" class="btn" data-modal-close>Cancelar</button>
        <button type="submit" class="btn btn-primary">Enviar interesse</button>
      </div>
    </form>
  </div>
</div>
@endif
@endsection
