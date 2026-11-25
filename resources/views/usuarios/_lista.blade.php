{{-- Lista de usuários + paginação. Usada pela página "Usuários" e,
     com $modoSelecao = true, dentro do pop-up de pesquisa de alunos. --}}
@forelse ($usuarios as $usuario)
  @if ($modoSelecao)
    <label class="picker-row">
      <input class="picker-input" type="{{ $multiplo ? 'checkbox' : 'radio' }}" name="seletor"
             value="{{ $usuario->id }}" data-nome="{{ $usuario->nome }}" data-email="{{ $usuario->email }}">
      <div class="picker-row__info">
        <div class="picker-row__name">{{ $usuario->nome }}</div>
        <div class="picker-row__meta">
          {{ $usuario->email }}
          @if ($usuario->matricula) · Matrícula: {{ $usuario->matricula }} @endif
          @if (auth()->user()->isAdministrador() && $usuario->responsaveisVinculados->isNotEmpty())
            · Responsável: {{ $usuario->responsaveisVinculados->pluck('nome')->implode(', ') }}
          @endif
        </div>
      </div>
    </label>
  @else
    <div class="item-row">
      <div class="item-thumb" style="width:36px;height:36px;font-size:14px;font-weight:700">
        {{ collect(explode(' ', $usuario->nome))->map(fn($n) => mb_substr($n, 0, 1))->take(2)->implode('') }}
      </div>
      <div class="item-info">
        <div class="item-title">{{ $usuario->nome }}</div>
        <div class="item-meta">
          <span>{{ $usuario->email }}</span>

          @if ($usuario->isAluno())
            @if ($usuario->matricula)
              <span class="item-meta-sep">·</span><span>Matrícula: {{ $usuario->matricula }}</span>
            @endif
            @if ($usuario->responsaveisVinculados->isNotEmpty())
              <span class="item-meta-sep">·</span>
              <span>Responsáveis: {{ $usuario->responsaveisVinculados->pluck('nome')->implode(', ') }}</span>
            @endif
          @elseif ($usuario->isServidor())
            @if ($usuario->siape)
              <span class="item-meta-sep">·</span><span>SIAPE: {{ $usuario->siape }}</span>
            @endif
            @if ($usuario->setor)
              <span class="item-meta-sep">·</span><span>{{ $usuario->setor }}</span>
            @endif
          @elseif ($usuario->isResponsavel())
            @if ($usuario->alunosVinculados->isNotEmpty())
              <span class="item-meta-sep">·</span>
              <span>Responde por: {{ $usuario->alunosVinculados->pluck('nome')->implode(', ') }}</span>
            @else
              <span class="item-meta-sep">·</span><span>Nenhum aluno vinculado</span>
            @endif
          @endif
        </div>
      </div>
      <span class="badge">{{ $usuario->rotulo() }}</span>
      @if ($usuario->isServidor() && ! $usuario->administrador)
        <form method="POST" action="{{ route('usuarios.promover', $usuario) }}"
              onsubmit="return confirm(@js('Promover '.$usuario->nome.' a servidor administrador? Ele(a) poderá ver todos os usuários, cadastrar responsáveis e promover outros servidores.'));">
          @csrf
          @method('PATCH')
          <button type="submit" class="btn btn-sm">Promover a administrador</button>
        </form>
      @endif
      @if ($usuario->isResponsavel())
        <form id="form-vinculo-{{ $usuario->id }}" method="POST" action="{{ route('responsaveis.vincular', $usuario) }}" hidden>@csrf</form>
        <button type="button" class="btn btn-sm"
                data-picker
                data-picker-url="{{ route('usuarios.index', ['modo' => 'selecao', 'tipo' => 'aluno', 'multiplo' => 1]) }}"
                data-picker-multiple="true"
                data-picker-form="#form-vinculo-{{ $usuario->id }}"
                data-picker-title="Vincular alunos a {{ $usuario->nome }}"
                data-picker-confirm-label="Vincular">
          Vincular aluno
        </button>
      @endif
      @if (is_null($usuario->password))
        <span class="badge badge-lost" title="Ainda não definiu a senha">Senha pendente</span>
      @endif
    </div>
  @endif
@empty
  <div class="empty-state">
    <div class="empty-state__text">
      {{ $busca !== '' ? 'Nenhum resultado para "'.$busca.'".' : 'Nenhum usuário encontrado.' }}
    </div>
  </div>
@endforelse

@if ($usuarios->hasPages())
  <div style="padding:12px 18px">{{ $usuarios->links() }}</div>
@endif
