<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Criar Conta - Achados e Perdidos IFSC Tubarão</title>
<meta name="csrf-token" content="{{ csrf_token() }}">
<link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
<link href="{{ asset('css/app.css') }}" rel="stylesheet"/>
<style>
  .login-wrap { min-height:100vh; display:flex; align-items:center; justify-content:center; background:var(--bg); padding:24px 12px; }
  .login-panel { width:100%; max-width:400px; }
  .login-title { text-align:center; margin-bottom:18px; }
  .login-title strong { display:block; font-size:16px; color:var(--green-dark); }
  .login-title small { color:var(--muted); font-size:12.5px; }
  .perfil-tabs { display:flex; gap:6px; margin-bottom:16px; border:1px solid var(--border); border-radius:var(--r); padding:3px; background:var(--bg); }
  .perfil-tab { flex:1; text-align:center; padding:7px 0; border-radius:calc(var(--r) - 2px); cursor:pointer; font-size:13px; font-weight:600; color:var(--muted); user-select:none; }
  .perfil-tab.active { background:var(--green); color:#fff; }
  .usuario-group { display:flex; align-items:stretch; }
  .usuario-group input { border-top-right-radius:0; border-bottom-right-radius:0; flex:1; min-width:0; }
  .usuario-dominio { display:flex; align-items:center; padding:0 10px; background:var(--bg); border:1px solid var(--border); border-left:none; border-top-right-radius:var(--r); border-bottom-right-radius:var(--r); font-size:12.5px; color:var(--muted); white-space:nowrap; }
  .campo-perfil { display:none; }
  .campo-perfil.ativo { display:block; }
  .login-footer { text-align:center; margin-top:14px; font-size:13px; color:var(--muted); }
</style>
</head>
<body>
  <div class="login-wrap">
    <div class="login-panel">
      <div style="margin-bottom:12px">
        <a href="{{ route('login') }}" class="back-btn" title="Voltar ao login" aria-label="Voltar ao login">
          <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
        </a>
      </div>
      <div class="login-title">
        <strong>Instituto Federal SC - Câmpus Tubarão</strong>
        <small>Sistema de Achados e Perdidos</small>
      </div>
      <div class="panel">
        <div class="panel__head">
          <span class="panel__title">Criar Conta</span>
        </div>
        <div class="panel__body">

          @if ($errors->any())
            <div class="info-note amber" style="margin-bottom:14px">
              <span>{{ $errors->first() }}</span>
            </div>
          @endif

          <div class="info-note" style="margin-bottom:14px">
            <span>Cadastro exclusivo para Aluno e Servidor com e-mail institucional do IFSC. O responsável é cadastrado apenas pela secretaria.</span>
          </div>

          <form method="POST" action="{{ route('register') }}">
            @csrf

            <div class="perfil-tabs">
              <div class="perfil-tab active" data-perfil="aluno" data-dominio="@aluno.ifsc.edu.br">Sou Aluno</div>
              <div class="perfil-tab" data-perfil="servidor" data-dominio="@ifsc.edu.br">Sou Servidor</div>
            </div>
            <input type="hidden" name="perfil" id="perfil-input" value="{{ old('perfil', 'aluno') }}">

            <div class="form-group">
              <label for="nome">Nome completo <span class="required">*</span></label>
              <input type="text" id="nome" name="nome" value="{{ old('nome') }}" placeholder="Seu nome completo" required autofocus>
            </div>

            <div class="form-group">
              <label for="usuario">Usuário institucional <span class="required">*</span></label>
              <div class="usuario-group">
                <input type="text" id="usuario" name="usuario" value="{{ old('usuario') }}" placeholder="seu.nome" required autocapitalize="off" autocorrect="off">
                <span class="usuario-dominio" id="usuario-dominio">@aluno.ifsc.edu.br</span>
              </div>
              <div class="field-hint">Será a sua identificação para entrar no sistema. O domínio institucional é fixo - não é possível cadastrar outro e-mail.</div>
            </div>

            <div class="campo-perfil ativo" id="campo-aluno">
              <div class="form-group">
                <label for="matricula">Matrícula <span class="required">*</span></label>
                <input type="text" id="matricula" name="matricula" value="{{ old('matricula') }}" placeholder="Ex.: 202410003814"
                       inputmode="numeric" maxlength="12" pattern="[0-9]{12}" title="12 dígitos" autocomplete="off">
                <div class="field-hint">12 dígitos, somente números.</div>
              </div>
            </div>

            <div class="campo-perfil" id="campo-servidor">
              <div class="form-row">
                <div class="form-group">
                  <label for="siape">SIAPE <span class="required">*</span></label>
                  <input type="text" id="siape" name="siape" value="{{ old('siape') }}" placeholder="Ex.: 1234567">
                </div>
                <div class="form-group">
                  <label for="setor">Setor <span class="required">*</span></label>
                  <input type="text" id="setor" name="setor" value="{{ old('setor') }}" placeholder="Ex.: Secretaria Acadêmica">
                </div>
              </div>
            </div>

            <div class="form-group">
              <label for="password">Senha <span class="required">*</span></label>
              <input type="password" id="password" name="password" required minlength="6" autocomplete="new-password">
              <div class="field-hint">Mínimo de 6 caracteres.</div>
            </div>
            <div class="form-group">
              <label for="password_confirmation">Confirmar senha <span class="required">*</span></label>
              <input type="password" id="password_confirmation" name="password_confirmation" required minlength="6" autocomplete="new-password">
            </div>

            <div class="form-actions" style="justify-content:stretch">
              <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Criar Conta</button>
            </div>
          </form>

          <div class="login-footer">
            Já tem uma conta? <a href="{{ route('login') }}">Entrar</a>
          </div>

        </div>
      </div>
    </div>
  </div>

  <script src="{{ asset('js/senha.js') }}"></script>
  <script>
  (function(){
    var matricula = document.getElementById('matricula');
    matricula.addEventListener('input', function(){
      matricula.value = matricula.value.replace(/\D/g, '').slice(0, 12);
    });

    var tabs = document.querySelectorAll('.perfil-tab');
    var perfilInput = document.getElementById('perfil-input');
    var dominioLabel = document.getElementById('usuario-dominio');
    var campoAluno = document.getElementById('campo-aluno');
    var campoServidor = document.getElementById('campo-servidor');

    function selecionar(tab) {
      tabs.forEach(function(t){ t.classList.remove('active'); });
      tab.classList.add('active');
      perfilInput.value = tab.dataset.perfil;
      dominioLabel.textContent = tab.dataset.dominio;

      var ehAluno = tab.dataset.perfil === 'aluno';
      campoAluno.classList.toggle('ativo', ehAluno);
      campoServidor.classList.toggle('ativo', !ehAluno);
    }

    tabs.forEach(function(tab){
      tab.addEventListener('click', function(){ selecionar(tab); });
    });

    var perfilAtual = perfilInput.value;
    tabs.forEach(function(tab){
      if (tab.dataset.perfil === perfilAtual) selecionar(tab);
    });
  })();
  </script>
</body>
</html>
