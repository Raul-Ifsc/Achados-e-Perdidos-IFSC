<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Entrar - Achados e Perdidos IFSC Tubarão</title>
<meta name="csrf-token" content="{{ csrf_token() }}">
<link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
<link href="{{ asset('css/app.css') }}" rel="stylesheet"/>
<style>
  .login-wrap { min-height:100vh; display:flex; align-items:center; justify-content:center; background:var(--bg); padding:24px 12px; }
  .login-panel { width:100%; max-width:380px; }
  .login-title { text-align:center; margin-bottom:18px; }
  .login-title strong { display:block; font-size:16px; color:var(--green-dark); }
  .login-title small { color:var(--muted); font-size:12.5px; }
  .perfil-tabs { display:flex; gap:6px; margin-bottom:16px; border:1px solid var(--border); border-radius:var(--r); padding:3px; background:var(--bg); }
  .perfil-tab { flex:1; text-align:center; padding:7px 4px; border-radius:calc(var(--r) - 2px); cursor:pointer; font-size:12.5px; font-weight:600; color:var(--muted); user-select:none; }
  .perfil-tab.active { background:var(--green); color:#fff; }
  .usuario-group { display:flex; align-items:stretch; }
  .usuario-group input { border-top-right-radius:0; border-bottom-right-radius:0; flex:1; min-width:0; }
  .usuario-dominio { display:flex; align-items:center; padding:0 10px; background:var(--bg); border:1px solid var(--border); border-left:none; border-top-right-radius:var(--r); border-bottom-right-radius:var(--r); font-size:12.5px; color:var(--muted); white-space:nowrap; }
  .login-links { display:flex; justify-content:space-between; font-size:13px; margin-top:14px; }
</style>
</head>
<body>
  <div class="login-wrap">
    <div class="login-panel">
      <div class="login-title">
        <strong>Instituto Federal SC - Câmpus Tubarão</strong>
        <small>Sistema de Achados e Perdidos</small>
      </div>
      <div class="panel">
        <div class="panel__head">
          <span class="panel__title">Acesso Institucional</span>
        </div>
        <div class="panel__body">

          @if (session('sucesso'))
            <div class="info-note green" style="margin-bottom:14px">
              <span>{{ session('sucesso') }}</span>
            </div>
          @endif

          @if ($errors->any())
            <div class="info-note amber" style="margin-bottom:14px">
              <span>{{ $errors->first() }}</span>
            </div>
          @endif

          <form method="POST" action="{{ route('login') }}">
            @csrf

            <div class="perfil-tabs">
              <div class="perfil-tab active" data-perfil="aluno" data-dominio="@aluno.ifsc.edu.br">Aluno</div>
              <div class="perfil-tab" data-perfil="servidor" data-dominio="@ifsc.edu.br">Servidor</div>
              <div class="perfil-tab" data-perfil="responsavel">Responsável</div>
            </div>
            <input type="hidden" name="perfil" id="perfil-input" value="{{ old('perfil', 'aluno') }}">

            <div class="form-group" id="campo-usuario">
              <label for="usuario">Usuário institucional <span class="required">*</span></label>
              <div class="usuario-group">
                <input type="text" id="usuario" name="usuario" autocomplete="username" value="{{ old('usuario') }}" placeholder="seu.nome" autofocus autocapitalize="off" autocorrect="off">
                <span class="usuario-dominio" id="usuario-dominio">@aluno.ifsc.edu.br</span>
              </div>
              <div class="field-hint">O mesmo usuário do Moodle/SIGAA - sem o "@domínio".</div>
            </div>

            <div class="form-group d-none" id="campo-email" style="display:none">
              <label for="email">E-mail <span class="required">*</span></label>
              <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="seu@email.com">
            </div>

            <div class="form-group">
              <label for="password">Senha <span class="required">*</span></label>
              <input type="password" id="password" name="password" required autocomplete="current-password">
              <div class="field-hint">A mesma senha utilizada no Moodle / LDAP institucional do IFSC.</div>
            </div>
            <div class="form-actions" style="justify-content:stretch">
              <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Entrar</button>
            </div>
          </form>

          <div class="login-links">
            <a href="{{ route('password.request') }}">Esqueceu a senha?</a>
            <a href="{{ route('register') }}">Criar conta (Aluno/Servidor)</a>
          </div>

        </div>
      </div>
    </div>
  </div>

  <script>
  (function(){
    var tabs = document.querySelectorAll('.perfil-tab');
    var perfilInput = document.getElementById('perfil-input');
    var dominioLabel = document.getElementById('usuario-dominio');
    var campoUsuario = document.getElementById('campo-usuario');
    var campoEmail = document.getElementById('campo-email');
    var inputUsuario = document.getElementById('usuario');
    var inputEmail = document.getElementById('email');

    function selecionar(tab) {
      tabs.forEach(function(t){ t.classList.remove('active'); });
      tab.classList.add('active');
      perfilInput.value = tab.dataset.perfil;

      var ehResponsavel = tab.dataset.perfil === 'responsavel';
      campoUsuario.style.display = ehResponsavel ? 'none' : 'block';
      campoEmail.style.display = ehResponsavel ? 'block' : 'none';
      inputUsuario.required = !ehResponsavel;
      inputEmail.required = ehResponsavel;

      if (!ehResponsavel) {
        dominioLabel.textContent = tab.dataset.dominio;
      }
    }

    tabs.forEach(function(tab){
      tab.addEventListener('click', function(){ selecionar(tab); });
    });

    // Mantém a aba selecionada caso o formulário volte com erro de validação
    var perfilAtual = perfilInput.value;
    tabs.forEach(function(tab){
      if (tab.dataset.perfil === perfilAtual) selecionar(tab);
    });
  })();
  </script>
  <script src="{{ asset('js/senha.js') }}"></script>
</body>
</html>
