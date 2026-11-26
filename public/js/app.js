/* ============================================================
   Achados e Perdidos - comportamentos de interface
   (pop-ups, seletor de alunos com pesquisa). Sem dependências.
   ============================================================ */
(function () {
  'use strict';

  /* ------------------------------------------------------------
     0. LOADING STATES GLOBAIS
     - Botões com data-loading mostram spinner e desabilitam
     - Forms interceptados para loading no submit
     - Links data-modal-open com loading no modal
   ------------------------------------------------------------ */
  function setButtonLoading(btn, loading) {
    if (!btn) return;
    if (loading) {
      btn.dataset.originalHtml = btn.innerHTML;
      btn.disabled = true;
      btn.classList.add('btn--loading');
      // Adiciona spinner mantendo o texto original (transparente) para preservar largura
      btn.innerHTML = btn.dataset.originalHtml + '<svg class="spinner" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"/><path d="M12 2a10 10 0 0 1 10 10" stroke-opacity="1"/></svg>';
    } else {
      btn.disabled = false;
      btn.classList.remove('btn--loading');
      if (btn.dataset.originalHtml) {
        btn.innerHTML = btn.dataset.originalHtml;
        delete btn.dataset.originalHtml;
      }
    }
  }

  // Intercepta submit de forms para loading no botão
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || form.dataset.noLoading) return;
    var submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn && !submitBtn.disabled) {
      setButtonLoading(submitBtn, true);
      // Reabilita após 10s se não houve redirect (fallback)
      setTimeout(function() { setButtonLoading(submitBtn, false); }, 10000);
    }
  });

  // Intercepta clicks em botões data-loading (ex.: ações em modais)
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-loading]');
    if (!btn) return;
    setButtonLoading(btn, true);
  });

  // Loading ao abrir modal via link (fetch de conteúdo se necessário)
  document.addEventListener('click', function (e) {
    var abrir = e.target.closest('[data-modal-open]');
    if (!abrir) return;
    var overlay = document.querySelector(abrir.getAttribute('data-modal-open'));
    if (overlay && !overlay.classList.contains('open')) {
      var firstBtn = overlay.querySelector('button[type="submit"], .btn-primary');
      if (firstBtn) setButtonLoading(firstBtn, false); // garante limpo ao abrir
    }
  });

  /* ------------------------------------------------------------
     1. MODAIS (pop-ups) genéricos
     Abrir:  <button data-modal-open="#id-do-modal">
     Fechar: qualquer elemento com data-modal-close, clique no
             fundo escuro, ou tecla Esc.
     ------------------------------------------------------------ */
  var focoAnterior = [];

  function abrirModal(overlay) {
    if (!overlay || overlay.classList.contains('open')) return;
    focoAnterior.push(document.activeElement);
    overlay.classList.add('open');
    overlay.setAttribute('aria-hidden', 'false');
    document.body.classList.add('modal-open');

    var alvo = overlay.querySelector('[data-foco]') || overlay.querySelector('.modal');
    if (alvo) {
      if (!alvo.hasAttribute('tabindex')) alvo.setAttribute('tabindex', '-1');
      alvo.focus();
    }
  }

  function fecharModal(overlay) {
    if (!overlay || !overlay.classList.contains('open')) return;
    overlay.classList.remove('open');
    overlay.setAttribute('aria-hidden', 'true');
    if (!document.querySelector('.modal-overlay.open')) {
      document.body.classList.remove('modal-open');
    }
    var anterior = focoAnterior.pop();
    if (anterior && typeof anterior.focus === 'function') anterior.focus();
  }

  // Só fecha pelo fundo se o clique COMEÇOU no fundo (evita fechar sem querer
  // quando alguém seleciona texto dentro do pop-up e solta o mouse fora).
  var cliqueComecouNoFundo = false;
  document.addEventListener('mousedown', function (e) {
    cliqueComecouNoFundo = !!(e.target.classList && e.target.classList.contains('modal-overlay'));
  });

  document.addEventListener('click', function (e) {
    var abrir = e.target.closest('[data-modal-open]');
    if (abrir) {
      e.preventDefault();
      abrirModal(document.querySelector(abrir.getAttribute('data-modal-open')));
      return;
    }

    var fechar = e.target.closest('[data-modal-close]');
    if (fechar) {
      e.preventDefault();
      fecharModal(fechar.closest('.modal-overlay'));
      return;
    }

    if (cliqueComecouNoFundo && e.target.classList && e.target.classList.contains('modal-overlay')) {
      fecharModal(e.target);
    }
  });

  document.addEventListener('keydown', function (e) {
    var abertos = document.querySelectorAll('.modal-overlay.open');
    if (!abertos.length) return;
    var topo = abertos[abertos.length - 1];

    if (e.key === 'Escape') {
      fecharModal(topo);
      return;
    }

    // Mantém o Tab circulando só dentro do pop-up aberto.
    if (e.key === 'Tab') {
      var focaveis = topo.querySelectorAll(
        'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select, textarea, [tabindex]:not([tabindex="-1"])'
      );
      if (!focaveis.length) return;
      var primeiro = focaveis[0];
      var ultimo = focaveis[focaveis.length - 1];
      var caixa = topo.querySelector('.modal');

      if (e.shiftKey && (document.activeElement === primeiro || document.activeElement === caixa)) {
        e.preventDefault();
        ultimo.focus();
      } else if (!e.shiftKey && document.activeElement === ultimo) {
        e.preventDefault();
        primeiro.focus();
      }
    }
  });

  // Abre automaticamente: pop-ups marcados com data-abrir-ao-carregar
  // (ex.: voltou de um erro de validação) ou cujo data-hash bate com o
  // trecho "#..." da URL (ex.: link "É meu" da listagem → #reivindicar).
  document.addEventListener('DOMContentLoaded', function () {
    var hash = window.location.hash.replace('#', '');
    document.querySelectorAll('.modal-overlay').forEach(function (overlay) {
      if (overlay.hasAttribute('data-abrir-ao-carregar') ||
          (hash && overlay.getAttribute('data-hash') === hash)) {
        abrirModal(overlay);
      }
    });
  });

  /* ------------------------------------------------------------
     2. SELETOR DE ALUNOS (pop-up com pesquisa)
     Reaproveita a própria tela "Usuários": o servidor devolve só a
     lista (sem o resto da página) quando recebe ?parcial=1.

     <button data-picker
             data-picker-url="…/usuarios?modo=selecao&tipo=aluno"
             data-picker-multiple="true|false"
             data-picker-title="…" data-picker-confirm-label="…"

             # modo "chips": mostra os escolhidos num formulário
             data-picker-target="#caixa-de-chips"
             data-picker-name="aluno_ids[]"

             # modo "enviar": preenche input[name=aluno_id] (ou aluno_ids[], se
             # múltiplo) e envia o form
             data-picker-form="#form-definir-dono">
     ------------------------------------------------------------ */
  var seletor = null;   // elementos do pop-up (criado na 1ª vez que usar)
  var estado = null;    // escolhas e configuração da abertura atual
  var contadorReq = 0;  // ignora respostas atrasadas de pesquisas antigas
  var timerBusca = null;

  function iniciarSeletor() {
    if (seletor) return true;
    var overlay = document.getElementById('modal-seletor');
    if (!overlay) return false;

    seletor = {
      overlay: overlay,
      titulo: document.getElementById('seletor-titulo'),
      busca: document.getElementById('seletor-busca'),
      corpo: document.getElementById('seletor-corpo'),
      contagem: document.getElementById('seletor-contagem'),
      confirmar: document.getElementById('seletor-confirmar')
    };

    // Pesquisa com atraso (só busca quando a pessoa para de digitar).
    seletor.busca.addEventListener('input', function () {
      clearTimeout(timerBusca);
      timerBusca = setTimeout(function () {
        if (estado) carregar(urlLista(estado.base, seletor.busca.value.trim()));
      }, 300);
    });

    // Marcar / desmarcar um aluno na lista.
    seletor.corpo.addEventListener('change', function (e) {
      var campo = e.target;
      if (!campo.classList || !campo.classList.contains('picker-input') || !estado) return;
      var dados = { id: campo.value, nome: campo.getAttribute('data-nome'), email: campo.getAttribute('data-email') || '' };

      if (estado.multiplo) {
        if (campo.checked) estado.selecionados.set(dados.id, dados);
        else estado.selecionados.delete(dados.id);
      } else {
        estado.selecionados.clear();
        estado.selecionados.set(dados.id, dados);
      }
      atualizarRodape();
    });

    // Paginação dentro do pop-up: troca só a lista, sem recarregar a página.
    seletor.corpo.addEventListener('click', function (e) {
      var link = e.target.closest('a[href]');
      if (!link) return;
      e.preventDefault();
      carregar(link.href);
    });

    seletor.confirmar.addEventListener('click', confirmarSelecao);
    return true;
  }

  function urlLista(base, termo) {
    var url = new URL(base, window.location.href);
    url.searchParams.set('parcial', '1');
    if (termo) url.searchParams.set('busca', termo);
    else url.searchParams.delete('busca');
    return url.toString();
  }

  function carregar(url) {
    var meu = ++contadorReq;
    seletor.corpo.innerHTML = '<div class="picker-loading">Carregando…</div>';

    fetch(url, {
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
      credentials: 'same-origin'
    })
      .then(function (resposta) {
        if (!resposta.ok) throw new Error('HTTP ' + resposta.status);
        return resposta.text();
      })
      .then(function (html) {
        if (meu !== contadorReq) return;
        seletor.corpo.innerHTML = html;
        marcarSelecionados();
      })
      .catch(function () {
        if (meu !== contadorReq) return;
        seletor.corpo.innerHTML = '<div class="picker-loading">Não foi possível carregar a lista. Feche e tente novamente.</div>';
      });
  }

  function marcarSelecionados() {
    seletor.corpo.querySelectorAll('.picker-input').forEach(function (campo) {
      campo.checked = estado.selecionados.has(campo.value);
    });
    atualizarRodape();
  }

  function atualizarRodape() {
    var n = estado.selecionados.size;
    var texto;
    if (n === 0) {
      texto = 'Nenhum aluno selecionado';
    } else if (estado.multiplo) {
      texto = n + (n === 1 ? ' aluno selecionado' : ' alunos selecionados');
    } else {
      texto = estado.selecionados.values().next().value.nome;
    }
    seletor.contagem.textContent = texto;
    seletor.confirmar.disabled = n === 0;
  }

  function abrirSeletor(gatilho) {
    if (!iniciarSeletor()) return;

    var seletorAlvo = gatilho.getAttribute('data-picker-target');
    var seletorForm = gatilho.getAttribute('data-picker-form');

    estado = {
      base: gatilho.getAttribute('data-picker-url'),
      multiplo: gatilho.getAttribute('data-picker-multiple') === 'true',
      alvo: seletorAlvo ? document.querySelector(seletorAlvo) : null,
      nomeCampo: gatilho.getAttribute('data-picker-name') || 'aluno_ids[]',
      form: seletorForm ? document.querySelector(seletorForm) : null,
      selecionados: new Map()
    };

    // Já escolhidos antes (chips que estão na tela) começam marcados.
    if (estado.alvo) {
      estado.alvo.querySelectorAll('.chip').forEach(function (chip) {
        estado.selecionados.set(chip.getAttribute('data-id'), {
          id: chip.getAttribute('data-id'),
          nome: chip.getAttribute('data-nome'),
          email: chip.getAttribute('data-email') || ''
        });
      });
    }

    seletor.titulo.textContent = gatilho.getAttribute('data-picker-title') || 'Selecionar aluno';
    seletor.confirmar.textContent = gatilho.getAttribute('data-picker-confirm-label') || 'Confirmar seleção';
    seletor.busca.value = '';
    atualizarRodape();
    abrirModal(seletor.overlay);
    carregar(urlLista(estado.base, ''));
  }

  function confirmarSelecao() {
    if (!estado || estado.selecionados.size === 0) return;
    var escolhidos = Array.from(estado.selecionados.values());

    if (estado.form) {
      var campo = estado.form.querySelector('input[name="aluno_id"]');
      if (campo) {
        campo.value = escolhidos[0].id;
      } else {
        escolhidos.forEach(function (aluno) {
          var oculto = document.createElement('input');
          oculto.type = 'hidden';
          oculto.name = 'aluno_ids[]';
          oculto.value = aluno.id;
          estado.form.appendChild(oculto);
        });
      }
      fecharModal(seletor.overlay);
      estado.form.submit();
      return;
    }

    if (estado.alvo) renderizarChips(estado.alvo, escolhidos, estado.nomeCampo);
    fecharModal(seletor.overlay);
  }

  // Desenha os "chips" (etiquetas) dos escolhidos + os campos escondidos
  // que o formulário envia. textContent evita injeção de HTML pelo nome.
  function renderizarChips(alvo, itens, nomeCampo) {
    alvo.textContent = '';

    if (!itens.length) {
      var vazio = document.createElement('span');
      vazio.className = 'chips__vazio';
      vazio.textContent = alvo.getAttribute('data-vazio') || 'Nenhum aluno selecionado.';
      alvo.appendChild(vazio);
      return;
    }

    itens.forEach(function (item) {
      var chip = document.createElement('span');
      chip.className = 'chip';
      chip.setAttribute('data-id', item.id);
      chip.setAttribute('data-nome', item.nome);
      chip.setAttribute('data-email', item.email || '');
      chip.title = item.email || '';
      chip.appendChild(document.createTextNode(item.nome + ' '));

      var remover = document.createElement('button');
      remover.type = 'button';
      remover.className = 'chip__remove';
      remover.setAttribute('aria-label', 'Remover ' + item.nome);
      remover.textContent = '×';
      chip.appendChild(remover);

      var oculto = document.createElement('input');
      oculto.type = 'hidden';
      oculto.name = nomeCampo;
      oculto.value = item.id;
      chip.appendChild(oculto);

      alvo.appendChild(chip);
    });
  }

  document.addEventListener('click', function (e) {
    // Botão que abre o seletor
    var gatilho = e.target.closest('[data-picker]');
    if (gatilho) {
      e.preventDefault();
      abrirSeletor(gatilho);
      return;
    }

    // × de um chip
    var remover = e.target.closest('.chip__remove');
    if (remover) {
      var chip = remover.closest('.chip');
      var caixa = chip.parentElement;
      chip.remove();
      if (!caixa.querySelector('.chip')) renderizarChips(caixa, [], '');
    }
  });

  // Formulários que exigem ao menos um chip (ex.: cadastro de responsável).
  document.addEventListener('submit', function (e) {
    var form = e.target;
    var seletorChips = form.getAttribute && form.getAttribute('data-exige-chips');
    if (!seletorChips) return;

    var caixa = document.querySelector(seletorChips);
    if (caixa && !caixa.querySelector('.chip')) {
      e.preventDefault();
      var aviso = form.querySelector('[data-erro-chips]');
      if (aviso) aviso.hidden = false;
    }
  });
})();
