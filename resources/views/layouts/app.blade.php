<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>@yield('titulo', 'Achados e Perdidos') - IFSC Câmpus Tubarão</title>
<meta name="csrf-token" content="{{ csrf_token() }}">
<link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@300;400;500;600;700&family=Source+Serif+4:wght@400;600&display=swap" rel="stylesheet"/>
<link href="{{ asset('css/app.css') }}" rel="stylesheet"/>
</head>
<body>

<header class="header">
  <div class="header__inner">
    <a class="logo" href="{{ route('itens.index') }}" title="Ir para o início">
      <div class="logo__mark">
        <span class="lm-r"></span><span class="lm-g"></span><span class="lm-g"></span>
        <span class="lm-g"></span><span class="lm-g"></span><span class="lm-gd"></span>
        <span class="lm-g"></span><span class="lm-g"></span><span class="lm-e"></span>
      </div>
      <div class="logo__text">
        <strong>Instituto Federal</strong>
        <small>SC - Câmpus Tubarão</small>
      </div>
    </a>

    @auth
    <nav class="header__nav">
      <a class="nav-tab {{ request()->routeIs('itens.index') ? 'active' : '' }}" href="{{ route('itens.index') }}">
        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
        <span>Buscar Item</span>
      </a>
      <a class="nav-tab {{ request()->routeIs('itens.create') ? 'active' : '' }}" href="{{ route('itens.create') }}">
        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path d="M12 5v14M5 12h14"/></svg>
        <span>Cadastrar Item</span>
      </a>
      @if (auth()->user()->isAdministrador())
      <a class="nav-tab {{ request()->routeIs('usuarios.*') || request()->routeIs('responsaveis.create') || request()->routeIs('responsaveis.store') ? 'active' : '' }}" href="{{ route('usuarios.index') }}">
        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><circle cx="9" cy="7" r="4"/><path d="M17 11a4 4 0 1 0 0-8"/><path d="M1 21v-2a4 4 0 0 1 4-4h8a4 4 0 0 1 4 4v2"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/></svg>
        <span>Usuários</span>
      </a>
      @endif
      @if (auth()->user()->isServidor())
      <a class="nav-tab {{ request()->routeIs('itens.proximos-doacao') ? 'active' : '' }}" href="{{ route('itens.proximos-doacao') }}">
        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path d="M21 8v13H3V8"/><path d="M1 3h22v5H1z"/><path d="M10 12h4"/></svg>
        <span>Próximos da Doação</span>
      </a>
      <a class="nav-tab {{ request()->routeIs('estatisticas') ? 'active' : '' }}" href="{{ route('estatisticas') }}">
        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path d="M18 20V10M12 20V4M6 20v-6"/></svg>
        <span>Estatísticas</span>
      </a>
      @endif
      @if (auth()->user()->isResponsavel())
      <a class="nav-tab {{ request()->routeIs('responsaveis.meus-alunos') ? 'active' : '' }}" href="{{ route('responsaveis.meus-alunos') }}">
        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path d="M22 10v6M2 10l10-5 10 5-10 5-10-5Z"/><path d="M6 12v5c0 1 3 3 6 3s6-2 6-3v-5"/></svg>
        <span>Meus Alunos</span>
      </a>
      @endif
    </nav>

    <div class="header__right">
      @php
        $naoLidas = auth()->user()->unreadNotifications()->count();
        $avisos = auth()->user()->notifications()->latest()->limit(15)->get();
      @endphp
      <button type="button" class="btn btn-sm" data-modal-open="#modal-notificacoes" aria-label="Notificações">
        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
        @if ($naoLidas > 0)<span class="btn-count alert">{{ $naoLidas }}</span>@endif
      </button>
      <span class="role-toggle" title="Perfil autenticado via credenciais institucionais">
        <span class="role-btn active">{{ auth()->user()->rotulo() }}</span>
      </span>
      <div class="header__divider"></div>
      <span class="user-info" title="{{ auth()->user()->email }}">
        <span class="user-name">{{ auth()->user()->nome }}</span>
        <span class="user-avatar">{{ collect(explode(' ', auth()->user()->nome))->map(fn($n) => mb_substr($n, 0, 1))->take(2)->implode('') }}</span>
      </span>
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn btn-sm" style="margin-left:8px">Sair</button>
      </form>
    </div>
    @endauth
  </div>
</header>

<div class="page-header">
  <div class="page-header__inner">
    @hasSection('voltar')
      <a class="back-btn" href="@yield('voltar')" title="Voltar" aria-label="Voltar">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
      </a>
    @endif
    <nav class="crumbs" aria-label="Você está em">
      @unless (request()->routeIs('itens.index'))
        <a href="{{ route('itens.index') }}">Início</a>
      @endunless
      @yield('migalhas')
      <span class="crumb-current">@yield('subtitulo', '')</span>
    </nav>
  </div>
</div>

<div class="page active">
  <div class="container">

    @if (session('sucesso'))
      <div class="info-note green" style="margin-bottom:14px">
        <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" style="flex-shrink:0;margin-top:1px"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg>
        <span>{{ session('sucesso') }}</span>
      </div>
    @endif

    @if ($errors->any())
      <div class="info-note amber" style="margin-bottom:14px">
        <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" style="flex-shrink:0;margin-top:1px"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg>
        <span>
          @foreach ($errors->all() as $erro)
            {{ $erro }}<br>
          @endforeach
        </span>
      </div>
    @endif

    @yield('conteudo')

  </div>
</div>

@yield('modais')

@auth
<div class="modal-overlay" id="modal-notificacoes" aria-hidden="true">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="notificacoes-titulo">
    <div class="modal__head">
      <span class="modal__title" id="notificacoes-titulo">Notificações</span>
      <button type="button" class="modal__close" data-modal-close aria-label="Fechar">×</button>
    </div>
    <div class="modal__body">
      @forelse ($avisos as $aviso)
        <a href="{{ route('notificacoes.abrir', $aviso->id) }}" class="aviso {{ $aviso->read_at ? '' : 'aviso--nova' }}">
          <span class="aviso__titulo">{{ $aviso->data['titulo'] }}</span>
          <span class="aviso__texto">{{ $aviso->data['mensagem'] }}</span>
          <span class="aviso__data">{{ $aviso->created_at->format('d/m/Y H:i') }}</span>
        </a>
      @empty
        <div class="empty-state"><div class="empty-state__text">Nenhuma notificação.</div></div>
      @endforelse
    </div>
    <div class="modal__footer">
      @if ($naoLidas > 0)
        <form method="POST" action="{{ route('notificacoes.ler-todas') }}" style="margin-right:auto">
          @csrf
          <button type="submit" class="btn btn-sm">Marcar todas como lidas</button>
        </form>
      @endif
      <button type="button" class="btn" data-modal-close>Fechar</button>
    </div>
  </div>
</div>

@if (auth()->user()->isServidor())
{{-- Pop-up de pesquisa de alunos, reaproveitado por "Cadastrar Responsável" (administrador) e "Devolver item".
     O conteúdo da lista vem da própria tela Usuários (ver UsuarioController). --}}
<div class="modal-overlay" id="modal-seletor" aria-hidden="true">
  <div class="modal modal--lg" role="dialog" aria-modal="true" aria-labelledby="seletor-titulo">
    <div class="modal__head">
      <span class="modal__title" id="seletor-titulo">Selecionar aluno</span>
      <button type="button" class="modal__close" data-modal-close aria-label="Fechar">×</button>
    </div>
    <div class="picker-search">
      <input type="search" id="seletor-busca" data-foco placeholder="Pesquisar por nome, e-mail ou matrícula…" autocomplete="off">
    </div>
    <div class="modal__body modal__body--flush" id="seletor-corpo"></div>
    <div class="modal__footer">
      <span class="modal__info" id="seletor-contagem">Nenhum aluno selecionado</span>
      <button type="button" class="btn" data-modal-close>Cancelar</button>
      <button type="button" class="btn btn-primary" id="seletor-confirmar" disabled>Confirmar seleção</button>
    </div>
  </div>
</div>
@endif
@endauth

<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
