@extends('layouts.app')

@section('titulo', $item->nome)
@section('subtitulo', 'Detalhes do Item')
@section('voltar', $voltar)

@section('conteudo')
@php
  $ehServidor = auth()->user()->isServidor();
  $minhaPendente = $item->reivindicacoes->first(fn ($r) => $r->aluno_id === auth()->id() && $r->status->value === 'pendente');
  $pendentes = $item->reivindicacoes->filter(fn ($r) => $r->status->value === 'pendente')->count();
  $encontrado = $item->status->value === 'encontrado';
  $podeReivindicar = ! $ehServidor && $encontrado && ! $item->dono_id && ! $minhaPendente;
@endphp

<div class="panel">
  <div class="panel__head">
    <span class="panel__title">{{ $item->nome }}</span>
    @if ($ehServidor && ! $item->status->finalizado())
      <a href="{{ route('itens.edit', $item) }}" class="btn btn-sm">Editar</a>
    @endif
  </div>
  <div class="panel__body">

    {{-- Ações: cada uma abre um pop-up (histórico, reivindicações, devolução, doação, "É meu") --}}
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
                  data-picker-confirm-label="Marcar como devolvido">
            Marcar como devolvido
          </button>
          <button type="button" class="btn" data-modal-open="#modal-doar">Marcar como doado</button>
        @endif
      @endif

      @if ($podeReivindicar)
        <button type="button" class="btn btn-primary" data-modal-open="#modal-eumeu">É meu</button>
      @endif
    </div>

    @if (! $ehServidor && $minhaPendente)
      <div class="info-note" style="margin-bottom:14px">
        <span>Você registrou interesse neste item em {{ $minhaPendente->created_at->format('d/m/Y H:i') }}. Aguardando resposta da secretaria.</span>
      </div>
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

    <div class="detail-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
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
      @endif

      @if ($item->status->value === 'devolvido' && $item->dono)
        <div class="detail-field full" style="grid-column:1/-1">
          <div class="detail-field__label">Dono do Item</div>
          <div class="detail-field__value">{{ auth()->user()->isServidor() ? $item->dono->nome : 'Devolvido ao proprietário' }}</div>
        </div>
      @endif

      <div class="detail-field full" style="grid-column:1/-1">
        <div class="detail-field__label">{{ auth()->user()->isServidor() ? 'Cadastrado por' : 'Responsável pelo Achado' }}</div>
        <div class="detail-field__value">
          @if (auth()->user()->isServidor())
            {{ $item->usuario->nome }} &lt;{{ $item->usuario->email }}&gt;
          @else
            {{ $item->usuario->isAluno() ? 'Cadastrado por um Aluno' : 'Entregue na Portaria' }}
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
        <span class="modal__title" id="doar-titulo">Marcar como doado</span>
        <button type="button" class="modal__close" data-modal-close aria-label="Fechar">×</button>
      </div>
      <div class="modal__body">
        <div class="info-note amber">
          <span>Doado é um status final: depois de confirmar, o item não poderá mais ser alterado e as reivindicações pendentes serão encerradas.</span>
        </div>
      </div>
      <div class="modal__footer">
        <button type="button" class="btn" data-modal-close>Cancelar</button>
        <button type="submit" class="btn btn-primary">Confirmar doação</button>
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
     @if ($errors->has('justificativa')) data-abrir-ao-carregar @endif>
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
          <span>Para fins de segurança (antifraude), descreva um detalhe que apenas o dono real saberia. Seu nome ficará visível apenas para o servidor responsável.</span>
        </div>
        <div class="form-group" style="margin-bottom:0">
          <label for="justificativa">Prove que o item é seu <span class="required">*</span></label>
          <textarea id="justificativa" name="justificativa" rows="4" data-foco placeholder="Ex.: tem um adesivo de panda na tampa, a capa é de couro marrom desgastado no canto..." required></textarea>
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
