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
@php
  $ehServidor = auth()->user()->isServidor();
  // Servidor, ao cadastrar, escolhe entre "Perdi um item" e "Encontrei um item".
  $escolheSituacao = $ehServidor && ! $item;
  $situacao = $item ? $item->status->value : ($ehServidor ? old('status', 'encontrado') : 'perdido');
  $achadoNoCadastro = $item?->itemEncontrado?->achadoNoCadastro() ?? true;
  $rotuloData = ($situacao === 'encontrado' && $achadoNoCadastro) ? 'Data / Hora do Achado' : 'Data / Hora da Perda';
@endphp
<div class="layout-two">

  <div>
    <div class="panel">
      <div class="panel__head">
        <span class="panel__title">{{ $item ? 'Editar Registro' : 'Novo Registro' }}</span>
        @if ($item)
          <span class="badge {{ $item->status->badgeClass() }}">{{ $item->status->label() }}</span>
        @endif
      </div>
      <div class="panel__body">

        <form method="POST" action="{{ $item ? route('itens.update', $item) : route('itens.store') }}" enctype="multipart/form-data">
          @csrf
          @if ($item) @method('PUT') @endif

          @if ($escolheSituacao)
          <div class="form-group">
            <label>O que você deseja registrar? <span class="required">*</span></label>
            <div class="choice-group">
              <label class="choice">
                <input type="radio" name="status" value="perdido" @checked($situacao === 'perdido') required>
                <span>Perdi um item</span>
              </label>
              <label class="choice">
                <input type="radio" name="status" value="encontrado" @checked($situacao === 'encontrado') required>
                <span>Encontrei um item</span>
              </label>
            </div>
          </div>
          @endif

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
            <div class="upload-box">
              <div class="upload-area" id="upload-area" onclick="document.getElementById('fotos-input').click()">
                <div class="upload-area__icon"></div>
                <span id="upload-area-text">Clique para selecionar fotos ou arraste aqui</span>
              </div>
              {{-- Só aparece no celular/tablet: abre direto a câmera traseira --}}
              <button type="button" class="btn btn-camera" id="btn-camera">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                Tirar foto
              </button>
            </div>
            <input type="file" id="fotos-input" name="fotos[]" accept="image/*" multiple style="display:none">
            <input type="file" id="camera-input" accept="image/*" capture="environment" style="display:none">
            <div id="fotos-preview" style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap"></div>
          </div>

          <div class="form-group">
            <label for="nome">Nome do Item <span class="required">*</span></label>
            <input type="text" id="nome" name="nome" value="{{ old('nome', $item->nome ?? '') }}" placeholder="Ex.: Celular preto, Caderno azul..." required>
            <div class="match-alert" id="match-alert">
              Encontramos <strong id="match-count">0</strong> item(ns) parecido(s) registrado(s) recentemente.
              <a href="{{ route('itens.index') }}" id="match-link">Deseja vê-los antes de cadastrar?</a>
            </div>
          </div>

          <div class="form-group">
            <label for="descricao">Descrição do Objeto <span class="required">*</span></label>
            <textarea id="descricao" name="descricao" placeholder="Descreva características do objeto: cor, tamanho, marca, detalhes identificadores..." required minlength="10">{{ old('descricao', $item->descricao ?? '') }}</textarea>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="data_ocorrencia" id="label-data">{{ $rotuloData }} <span class="required">*</span></label>
              <input type="datetime-local" id="data_ocorrencia" name="data_ocorrencia"
                value="{{ old('data_ocorrencia', $item?->data_ocorrencia?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i')) }}"
                min="2000-01-01T00:00" max="{{ now()->format('Y-m-d\TH:i') }}" required>
            </div>
            <div class="form-group">
              <label for="local"><span id="label-local">{{ $situacao === 'encontrado' ? 'Local do Achado' : 'Local da Perda' }}</span> <span style="color:var(--hint);font-weight:400;text-transform:none;letter-spacing:0">(opcional)</span></label>
              <select id="local" name="local">
                <option value="">Selecione o local</option>
                @foreach ($locais as $local)
                  <option value="{{ $local }}" @selected(old('local', $item->local ?? '') === $local)>{{ $local }}</option>
                @endforeach
              </select>
            </div>
          </div>


          @if ($ehServidor && ($escolheSituacao || $situacao === 'encontrado'))
          <div class="form-group" id="secao-encontrado" @if ($situacao !== 'encontrado') hidden @endif>
            <div class="form-section-title">
              <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
              Guarda do item - Servidor
            </div>
            <div class="form-row">
              <div class="form-group">
                <label for="local_guarda">Local de Guarda Física</label>
                <input type="text" id="local_guarda" value="{{ $localGuarda }}" readonly style="background:#F5F5F5;color:var(--muted)">
              </div>
              <div class="form-group">
                <label for="meses_para_doacao">Prazo para doação/descarte <span class="required">*</span></label>
                <div class="input-sufixo">
                  <input type="number" id="meses_para_doacao" name="meses_para_doacao" min="1" max="24" step="1" inputmode="numeric"
                         value="{{ old('meses_para_doacao', $item?->itemEncontrado?->meses_para_doacao ?? $prazoPadrao) }}" @if ($situacao === 'encontrado') required @endif>
                  <span>meses</span>
                </div>
                <div class="field-hint">Passado esse prazo sem retirada, o item poderá ser doado ou descartado.</div>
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
          <div class="item-row item-row--link">
            <div class="item-thumb" style="width:36px;height:36px;font-size:18px">
              @if ($meuItem->fotos->isNotEmpty())
                <img src="{{ route('fotos.show', $meuItem->fotos->first()->caminho) }}" alt="{{ $meuItem->nome }}"
                     style="width:100%;height:100%;object-fit:cover;border-radius:inherit">
              @else
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="color:var(--hint)"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
              @endif
            </div>
            <div class="item-info">
              <div class="item-title" style="font-size:13px"><a class="item-link" href="{{ route('itens.show', $meuItem) }}">{{ $meuItem->nome }}</a></div>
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
            <div class="empty-state__icon"></div>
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
  var matchLink = document.getElementById('match-link');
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
            if (matchLink) {
              matchLink.href = '{{ route('itens.index') }}?descricao=' + encodeURIComponent(valor);
            }
          } else {
            alertBox.style.display = 'none';
          }
        });
    }, 350);
  });

  // Servidor: "Perdi um item" x "Encontrei um item" mostra/oculta os campos de guarda e ajusta os rótulos.
  var radios = document.querySelectorAll('input[name="status"][type="radio"]');
  var secao = document.getElementById('secao-encontrado');
  if (radios.length && secao) {
    var rotuloData = document.getElementById('label-data');
    var rotuloLocal = document.getElementById('label-local');
    var prazo = document.getElementById('meses_para_doacao');
    function aplicarSituacao() {
      var encontrado = document.querySelector('input[name="status"]:checked');
      encontrado = !!encontrado && encontrado.value === 'encontrado';
      secao.hidden = !encontrado;
      if (prazo) { prazo.disabled = !encontrado; prazo.required = encontrado; }
      rotuloData.firstChild.nodeValue = (encontrado ? 'Data / Hora do Achado' : 'Data / Hora da Perda') + ' ';
      rotuloLocal.textContent = encontrado ? 'Local do Achado' : 'Local da Perda';
    }
    radios.forEach(function(r){ r.addEventListener('change', aplicarSituacao); });
    aplicarSituacao();
  }

  // ===== FOTOS: galeria + câmera (compatível Safari/iOS) =====
  var MAX_FOTOS = 5;
  var MAX_LADO = 1600;           // redimensiona se maior
  var QUALIDADE = 0.8;           // JPEG quality
  var fotosInput = document.getElementById('fotos-input');
  var cameraInput = document.getElementById('camera-input');
  var btnCamera = document.getElementById('btn-camera');
  var preview = document.getElementById('fotos-preview');
  var areaText = document.getElementById('upload-area-text');
  var form = fotosInput ? fotosInput.closest('form') : null;

  // Array de fotos da câmera: cada item = { blob: Blob, name: string, dataUrl: string }
  var cameraPhotos = [];

  function renderizarPrevia() {
    preview.innerHTML = '';
    var total = 0;

    // Fotos da galeria (input files)
    if (fotosInput && fotosInput.files.length) {
      Array.prototype.forEach.call(fotosInput.files, function(f){
        addPreviewItem(f, f.name, 'galeria');
        total++;
      });
    }
    // Fotos da câmera (array interno)
    cameraPhotos.forEach(function(item){
      addPreviewItem(item.blob, item.name, 'camera');
      total++;
    });

    if (total === 0) {
      areaText.textContent = 'Clique para selecionar fotos ou arraste aqui';
    } else {
      areaText.textContent = total + ' foto(s) - clique para trocar';
    }
  }

  function addPreviewItem(blobOrFile, name, source) {
    var url = URL.createObjectURL(blobOrFile);
    var wrapper = document.createElement('div');
    wrapper.style.position = 'relative';
    wrapper.style.display = 'inline-block';
    var img = document.createElement('img');
    img.src = url;
    img.alt = name;
    img.title = name + (source === 'camera' ? ' (câmera)' : '');
    img.style.cssText = 'width:64px;height:64px;object-fit:cover;border-radius:6px;border:1px solid var(--border)';
    // Botão remover
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.textContent = '×';
    btn.style.cssText = 'position:absolute;top:-6px;right:-6px;width:20px;height:20px;border-radius:50%;background:#fff;border:1px solid var(--border);font-size:14px;line-height:18px;cursor:pointer;color:#c00';
    btn.onclick = function(e){
      e.stopPropagation();
      if (source === 'camera') {
        cameraPhotos = cameraPhotos.filter(function(p){ return p.blob !== blobOrFile; });
      } else if (fotosInput) {
        // Remove do input de arquivos recriando FileList sem o item
        var dt = new DataTransfer();
        Array.prototype.forEach.call(fotosInput.files, function(f){
          if (f !== blobOrFile) dt.items.add(f);
        });
        fotosInput.files = dt.files;
      }
      URL.revokeObjectURL(url);
      renderizarPrevia();
    };
    wrapper.appendChild(img);
    wrapper.appendChild(btn);
    preview.appendChild(wrapper);
  }

  // Galeria: input change
  if (fotosInput) {
    fotosInput.addEventListener('change', renderizarPrevia);
  }

  // Câmera: botão abre input hidden
  if (btnCamera && cameraInput) {
    btnCamera.addEventListener('click', function(){ cameraInput.click(); });
    cameraInput.addEventListener('change', function(){
      if (!cameraInput.files.length) return;
      var file = cameraInput.files[0];
      comprimirEAdicionar(file);
      cameraInput.value = ''; // permite tirar a mesma foto de novo se quiser
    });
  }

  // Compressão via Canvas (funciona em todo navegador moderno, inclusive Safari/iOS)
  function comprimirEAdicionar(file) {
    if (!file.type.startsWith('image/')) return;
    var img = new Image();
    img.onload = function(){
      var canvas = document.createElement('canvas');
      var w = img.width, h = img.height;
      if (w > MAX_LADO || h > MAX_LADO) {
        var ratio = Math.min(MAX_LADO / w, MAX_LADO / h);
        w = Math.round(w * ratio);
        h = Math.round(h * ratio);
      }
      canvas.width = w;
      canvas.height = h;
      var ctx = canvas.getContext('2d');
      ctx.drawImage(img, 0, 0, w, h);
      canvas.toBlob(function(blob){
        if (!blob) return;
        var baseName = file.name.replace(/\.[^.]+$/, '') || 'camera';
        var ext = '.jpg';
        var name = baseName + '_' + Date.now() + ext;
        if (cameraPhotos.length + (fotosInput ? fotosInput.files.length : 0) >= MAX_FOTOS) {
          alert('Envie no máximo ' + MAX_FOTOS + ' fotos por item.');
          return;
        }
        cameraPhotos.push({ blob: blob, name: name, dataUrl: URL.createObjectURL(blob) });
        renderizarPrevia();
      }, 'image/jpeg', QUALIDADE);
      URL.revokeObjectURL(img.src);
    };
    img.src = URL.createObjectURL(file);
  }

  // No submit do formulário: junta galeria + câmera num FormData único
  if (form) {
    form.addEventListener('submit', function(e){
      // Se não há fotos da câmera, deixa o submit nativo seguir normal
      if (cameraPhotos.length === 0) return;

      e.preventDefault();
      var fd = new FormData(form);

      // Remove o campo 'fotos[]' original (galeria) do FormData
      fd.delete('fotos[]');

      // Adiciona arquivos da galeria
      if (fotosInput && fotosInput.files.length) {
        Array.prototype.forEach.call(fotosInput.files, function(f){
          fd.append('fotos[]', f, f.name);
        });
      }
      // Adiciona fotos da câmera (blobs comprimidos)
      cameraPhotos.forEach(function(item){
        fd.append('fotos[]', item.blob, item.name);
      });

      // Envia via fetch
      var submitBtn = form.querySelector('button[type="submit"]');
      var originalText = submitBtn ? submitBtn.innerHTML : '';
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="animation:spin 1s linear infinite"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"/><path d="M12 2a10 10 0 0 1 10 10" stroke-opacity="1"/></svg> Salvando...';
      }

      fetch(form.action, {
        method: form.method,
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        credentials: 'same-origin'
      })
      .then(function(r){
        if (r.redirected) {
          window.location.href = r.url;
        } else if (r.ok) {
          return r.json().then(function(data){
            if (data.redirect) window.location.href = data.redirect;
            else window.location.reload();
          });
        } else {
          return r.json().then(function(err){ throw err; });
        }
      })
      .catch(function(err){
        if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = originalText; }
        var msg = (err && err.message) ? err.message : 'Erro ao salvar. Tente novamente.';
        if (err && err.errors) {
          var msgs = [];
          for (var k in err.errors) { msgs.push(err.errors[k][0]); }
          msg = msgs.join('\n');
        }
        alert(msg);
      });
    });
  }

  // Drag & drop na área de upload (apenas galeria)
  var uploadArea = document.getElementById('upload-area');
  if (uploadArea && fotosInput) {
    ['dragenter','dragover'].forEach(function(evt){
      uploadArea.addEventListener(evt, function(e){ e.preventDefault(); e.stopPropagation(); uploadArea.classList.add('drag-over'); });
    });
    ['dragleave','drop'].forEach(function(evt){
      uploadArea.addEventListener(evt, function(e){ e.preventDefault(); e.stopPropagation(); uploadArea.classList.remove('drag-over'); });
    });
    uploadArea.addEventListener('drop', function(e){
      var files = e.dataTransfer.files;
      if (files.length) {
        var dt = new DataTransfer();
        Array.prototype.forEach.call(fotosInput.files, function(f){ dt.items.add(f); });
        Array.prototype.forEach.call(files, function(f){ if (f.type.startsWith('image/')) dt.items.add(f); });
        if (dt.files.length > MAX_FOTOS) {
          alert('Envie no máximo ' + MAX_FOTOS + ' fotos por item.');
        } else {
          fotosInput.files = dt.files;
          renderizarPrevia();
        }
      }
    });
  }
})();
</script>

<style>
@keyframes spin { to { transform: rotate(360deg); } }
.upload-area.drag-over { border-color: var(--primary) !important; background: rgba(var(--primary-rgb), 0.08); }
</style>
@endsection
