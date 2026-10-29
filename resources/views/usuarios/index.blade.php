@extends('layouts.app')

@section('titulo', 'Usuários')
@section('subtitulo', 'Usuários')
@section('voltar', route('itens.index'))

@section('conteudo')
<div class="panel">
  <div class="panel__head">
    <span class="panel__title">{{ $usuarios->total() }} {{ $usuarios->total() == 1 ? 'usuário' : 'usuários' }}</span>
    {{-- O cadastro de responsável fica aqui dentro: só o Servidor cadastra, e já escolhe os alunos. --}}
    <a href="{{ route('responsaveis.create') }}" class="btn btn-sm btn-primary">+ Cadastrar Responsável</a>
  </div>

  <div class="panel__body" style="border-bottom:1px solid var(--border)">
    <form method="GET" action="{{ route('usuarios.index') }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
      @if ($tipoSelecionado)
        <input type="hidden" name="tipo" value="{{ $tipoSelecionado }}">
      @endif
      <input type="search" name="busca" value="{{ $busca }}" placeholder="Pesquisar por nome, e-mail, matrícula ou SIAPE…" style="flex:1;min-width:220px">
      <button type="submit" class="btn btn-primary">Pesquisar</button>
      @if ($busca !== '')
        <a href="{{ route('usuarios.index', array_filter(['tipo' => $tipoSelecionado])) }}" class="btn">Limpar</a>
      @endif
    </form>

    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:10px">
      <a href="{{ route('usuarios.index', array_filter(['busca' => $busca])) }}"
         class="btn btn-sm {{ ! $tipoSelecionado ? 'btn-primary' : '' }}">Todos</a>
      @foreach ($tipoOpcoes as $tipo)
        <a href="{{ route('usuarios.index', array_filter(['tipo' => $tipo->value, 'busca' => $busca])) }}"
           class="btn btn-sm {{ $tipoSelecionado === $tipo->value ? 'btn-primary' : '' }}">{{ $tipo->label() }}</a>
      @endforeach
    </div>
  </div>

  <div class="panel__body--flush">
    @include('usuarios._lista')
  </div>
</div>
@endsection
