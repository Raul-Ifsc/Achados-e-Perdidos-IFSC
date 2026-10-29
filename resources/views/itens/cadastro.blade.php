@extends('layouts.app')

@section('titulo', $item ? 'Editar Item' : 'Cadastrar Item')
@section('subtitulo', $item ? 'Editar' : 'Cadastrar Item')
@section('voltar', $item ? route('itens.show', $item) : route('itens.index'))
@if ($item)
  @section('migalhas')
    <a href="{{ route('itens.show', $item) }}">{{ \Illuminate\Support\Str::limit($item->nome, 32) }}</a>
  @endsection
@endif

@section('conteudo')
<div class="layout-two">

  <div>
    <div class="panel">
      <div class="panel__head">
        <span class="panel__title">{{ $item ? 'Editar Registro' : 'Novo Registro' }}</span>
        @php $statusAtual = $item->status ?? \App\Enums\StatusItem::PERDIDO; @endphp
        <span class="badge {{ $statusAtual->badgeClass() }}">{{ $statusAtual->label() }}</span>
      </div>
      <div class="panel__body">

        <form method="POST" action="{{ $item ? route('itens.update', $item) : route('itens.store') }}" enctype="multipart/form-data">
          @csrf
          @if ($item) @method('PUT') @endif

          @if ($item)
          <div class="form-group">
            <label>Fotos Atuais <span style="color:var(--hint);font-weight:400;text-transform:none;letter-spacing:0">(marque para remover)</span></label>
            @if ($item->fotos->isNotEmpty())
              <div style="display:flex;gap:10px;flex-wrap:wrap">
                @foreach ($item->fotos as $foto)
                  <label style="position:relative;cursor:pointer">
                    <img src="{{ route('fotos.show', $foto->caminho) }}" alt="Foto do item"
                         style="width:80px;height:80px;object-fit:cover;border-radius:8px;border:1px solid var(--border)">
                    <input type="checkbox" name="remover_fotos[]" value="{{ $foto->id }}"
                           style="position:absolute;top:4px;right:4px;width:18px;height:18px;accent-color:var(--red)">
                  </label>
                @endforeach
              </div>
            @else
              <div class="field-hint">Nenhuma foto cadastrada ainda.</div>
            @endif
          </div>
          @endif

          <div class="form-group">
            <label>{{ $item ? 'Adicionar Novas Fotos' : 'Fotos do Item' }} <span style="color:var(--hint);font-weight:400;text-transform:none;letter-spacing:0">(opcional)</span></label>
            <div class="upload-area" id="upload-area" onclick="document.getElementById('fotos-input').click()">
              <div class="upload-area__icon">📷</div>
              <span id="upload-area-text">Clique para selecionar fotos ou arraste aqui</span>
            </div>
            <input type="file" id="fotos-input" name="fotos[]" accept="image/*" multiple style="display:none">
            <div id="fotos-preview" style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap"></div>
          </div>

          <div class="form-group">
            <label for="nome">Nome do Item <span class="required">*</span></label>
            <input type="text" id="nome" name="nome" value="{{ old('nome', $item->nome ?? '') }}" placeholder="Ex.: Celular preto, Caderno azul..." required>
            <div class="match-alert" id="match-alert">
              🔍 Encontramos <strong id="match-count">0</strong> item(ns) parecido(s) registrado(s) recentemente.
              <a href="{{ route('itens.index') }}">Deseja vê-los antes de cadastrar?</a>
            </div>
          </div>

          <div class="form-group">
            <label for="descricao">Descrição do Objeto <span class="required">*</span></label>
            <textarea id="descricao" name="descricao" placeholder="Descreva características do objeto: cor, tamanho, marca, detalhes identificadores...">{{ old('descricao', $item->descricao ?? '') }}</textarea>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="data_ocorrencia">{{ auth()->user()->isAluno() ? 'Data / Hora da Perda' : 'Data / Hora do Achado' }} <span class="required">*</span></label>
              <input type="datetime-local" id="data_ocorrencia" name="data_ocorrencia"
                value="{{ old('data_ocorrencia', $item?->data_ocorrencia?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i')) }}" required>
            </div>
            <div class="form-group">
              <label for="local">Local <span style="color:var(--hint);font-weight:400;text-transform:none;letter-spacing:0">(opcional)</span></label>
              <select id="local" name="local">
                <option value="">Selecione o local</option>
                @foreach ($locais as $local)
                  <option value="{{ $local }}" @selected(old('local', $item->local ?? '') === $local)>{{ $local }}</option>
                @endforeach
              </select>
            </div>
          </div>


          @if (auth()->user()->isServidor())
          <div class="form-group">
            <div class="form-section-title">
              <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
              Campos Exclusivos — Servidor
            </div>
            <div class="form-row">
              <div class="form-group">
                <label for="status">Status do Item <span class="required">*</span></label>
                <select id="status" name="status" required>
                  @php $statusValorAtual = old('status', $item->status->value ?? 'encontrado'); @endphp
                  <option value="encontrado" @selected($statusValorAtual === 'encontrado')>Encontrado</option>
                  <option value="devolvido" @selected($statusValorAtual === 'devolvido')>Devolvido</option>
                  <option value="doado" @selected($statusValorAtual === 'doado')>Doado</option>
                  @if ($item)
                    <option value="perdido" @selected($statusValorAtual === 'perdido')>Perdido</option>
                  @endif
                </select>
              </div>
              <div class="form-group">
                <label for="local_guarda">Local de Guarda Física <span class="required">*</span></label>
                <select id="local_guarda" name="local_guarda">
                  <option value="">Selecione</option>
                  @foreach ($locaisGuarda as $lg)
                    <option value="{{ $lg }}" @selected(old('local_guarda', $item->itemEncontrado->local_guarda ?? '') === $lg)>{{ $lg }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="form-group">
              <label for="resp">Responsável pela Guarda</label>
              <input type="text" id="resp" value="{{ auth()->user()->nome }} (Servidor logado)" readonly style="background:#F5F5F5;color:var(--muted)">
              <div class="field-hint">Preenchido automaticamente com seu nome de servidor.</div>
            </div>
          </div>
          @endif

          <div class="form-actions">
            <a href="{{ $item ? route('itens.show', $item) : route('itens.index') }}" class="btn">Cancelar</a>
            <button type="submit" class="btn btn-primary">
              <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
              <span>{{ $item ? 'Salvar Alterações' : 'Salvar Item' }}</span>
            </button>
          </div>

        </form>
      </div>
    </div>
  </div>

  <aside>
    <div class="panel">
      <div class="panel__head"><span class="panel__title">Seus Registros</span></div>
      <div class="panel__body--flush">
        @forelse ($meusItens ?? auth()->user()->itensCadastrados()->latest()->limit(5)->get() as $meuItem)
          <div class="item-row">
            <div class="item-thumb" style="width:36px;height:36px;font-size:18px">
              @if ($meuItem->fotos->isNotEmpty())
                <img src="{{ route('fotos.show', $meuItem->fotos->first()->caminho) }}" alt="{{ $meuItem->nome }}"
                     style="width:100%;height:100%;object-fit:cover;border-radius:inherit">
              @else
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="color:var(--hint)"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
              @endif
            </div>
            <div class="item-info">
              <div class="item-title" style="font-size:13px">{{ $meuItem->nome }}</div>
              <div class="item-meta">{{ $meuItem->local ?? '—' }}</div>
            </div>
            <div class="item-right">
              <span class="badge {{ $meuItem->status->badgeClass() }}">{{ $meuItem->status->label() }}</span>
              @if (auth()->user()->isServidor())
                <a class="btn btn-sm" href="{{ route('itens.edit', $meuItem) }}">Editar</a>
              @endif
            </div>
          </div>
        @empty
          <div class="empty-state">
            <div class="empty-state__icon">📋</div>
            <div class="empty-state__text">Nenhum item cadastrado ainda.</div>
          </div>
        @endforelse
      </div>
    </div>
  </aside>

</div>

<script>
(function(){
  var nomeInput = document.getElementById('nome');
  var alertBox  = document.getElementById('match-alert');
  var countEl   = document.getElementById('match-count');
  var timer;
  nomeInput.addEventListener('input', function(){
    clearTimeout(timer);
    var valor = this.value;
    if (valor.trim().length <= 3) { alertBox.style.display = 'none'; return; }
    timer = setTimeout(function(){
      fetch('{{ route('itens.match') }}?nome=' + encodeURIComponent(valor))
        .then(function(r){ return r.json(); })
        .then(function(data){
          if (data.total > 0) {
            countEl.textContent = data.total;
            alertBox.style.display = 'block';
          } else {
            alertBox.style.display = 'none';
          }
        });
    }, 350);
  });

  // Confirmação visual do upload: mostra miniaturas das fotos escolhidas
  // assim que o usuário seleciona, antes mesmo de salvar o formulário.
  var fotosInput = document.getElementById('fotos-input');
  if (fotosInput) {
    var preview = document.getElementById('fotos-preview');
    var areaText = document.getElementById('upload-area-text');
    fotosInput.addEventListener('change', function(e){
      preview.innerHTML = '';
      var arquivos = Array.prototype.slice.call(e.target.files);
      if (arquivos.length === 0) {
        areaText.textContent = 'Clique para selecionar fotos ou arraste aqui';
        return;
      }
      areaText.textContent = arquivos.length + ' foto(s) selecionada(s) — clique para trocar';
      arquivos.forEach(function(arquivo){
        var reader = new FileReader();
        reader.onload = function(ev){
          var img = document.createElement('img');
          img.src = ev.target.result;
          img.alt = arquivo.name;
          img.title = arquivo.name;
          img.style.cssText = 'width:64px;height:64px;object-fit:cover;border-radius:6px;border:1px solid var(--border)';
          preview.appendChild(img);
        };
        reader.readAsDataURL(arquivo);
      });
    });
  }
})();
</script>
@endsection
