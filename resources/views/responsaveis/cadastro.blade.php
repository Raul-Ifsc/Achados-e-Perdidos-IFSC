@extends('layouts.app')

@section('titulo', 'Cadastrar Responsável')
@section('subtitulo', 'Cadastrar Responsável')
@section('voltar', route('usuarios.index'))
@section('migalhas')
  <a href="{{ route('usuarios.index') }}">Usuários</a>
@endsection

@section('conteudo')
<div class="layout-two">
  <div>
    <div class="panel">
      <div class="panel__head">
        <span class="panel__title">Novo Responsável</span>
      </div>
      <div class="panel__body">

        <div class="info-note" style="margin-bottom:14px">
          <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" style="flex-shrink:0;margin-top:1px"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg>
          <span>
            O responsável não define senha aqui — ao cadastrar, enviamos um
            e-mail para ele(a) criar a própria senha. O e-mail dele não
            precisa ser institucional (normalmente é alguém de fora do IFSC).
          </span>
        </div>

        <form method="POST" action="{{ route('responsaveis.store') }}" data-exige-chips="#chips-alunos">
          @csrf

          <div class="form-group">
            <label for="nome">Nome completo <span class="required">*</span></label>
            <input type="text" id="nome" name="nome" value="{{ old('nome') }}" placeholder="Nome completo do responsável" required autofocus>
          </div>

          <div class="form-group">
            <label for="email">E-mail <span class="required">*</span></label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="responsavel@email.com" required>
            <div class="field-hint">Para onde enviaremos o link de definição de senha.</div>
          </div>

          <div class="form-group">
            <label>Alunos vinculados <span class="required">*</span></label>
            <div>
              <button type="button" class="btn"
                      data-picker
                      data-picker-url="{{ route('usuarios.index', ['modo' => 'selecao', 'tipo' => 'aluno', 'multiplo' => 1]) }}"
                      data-picker-multiple="true"
                      data-picker-target="#chips-alunos"
                      data-picker-name="aluno_ids[]"
                      data-picker-title="Selecionar alunos vinculados"
                      data-picker-confirm-label="Confirmar seleção">
                🔍 Pesquisar e selecionar alunos
              </button>
            </div>

            {{-- Alunos escolhidos no pop-up (cada chip leva um campo escondido aluno_ids[]) --}}
            <div class="chips" id="chips-alunos" data-vazio="Nenhum aluno selecionado.">
              @forelse ($alunosSelecionados as $aluno)
                <span class="chip" data-id="{{ $aluno->id }}" data-nome="{{ $aluno->nome }}" data-email="{{ $aluno->email }}" title="{{ $aluno->email }}">
                  {{ $aluno->nome }}
                  <button type="button" class="chip__remove" aria-label="Remover {{ $aluno->nome }}">×</button>
                  <input type="hidden" name="aluno_ids[]" value="{{ $aluno->id }}">
                </span>
              @empty
                <span class="chips__vazio">Nenhum aluno selecionado.</span>
              @endforelse
            </div>
            <div class="field-hint" data-erro-chips hidden style="color:var(--red)">Selecione pelo menos um aluno.</div>
            <div class="field-hint">Um responsável pode estar ligado a vários alunos.</div>
          </div>

          <div class="form-actions">
            <a href="{{ route('usuarios.index') }}" class="btn">Cancelar</a>
            <button type="submit" class="btn btn-primary">Cadastrar Responsável</button>
          </div>

        </form>
      </div>
    </div>
  </div>

  <aside>
    <div class="panel">
      <div class="panel__head"><span class="panel__title">Como funciona</span></div>
      <div class="panel__body">
        <ol style="padding-left:18px;margin:0;font-size:13px;color:var(--muted);line-height:1.6">
          <li>Preencha nome e e-mail do responsável.</li>
          <li>Clique em "Pesquisar e selecionar alunos" e marque um ou mais alunos na janela que abrir.</li>
          <li>O sistema cria a conta (perfil Responsável) já ligada a esses alunos, sem senha.</li>
          <li>Um e-mail é enviado ao responsável com um link para definir a senha.</li>
          <li>A partir daí, ele(a) entra pela aba "Responsável" na tela de login.</li>
        </ol>
      </div>
    </div>
  </aside>
</div>
@endsection
