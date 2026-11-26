<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Esqueci minha senha - Achados e Perdidos IFSC Tubarão</title>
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
          <span class="panel__title">Esqueci minha senha</span>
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

          <p class="field-hint" style="margin-bottom:14px">
            Informe seu usuário (ou e-mail, se for Responsável) para receber um link de redefinição de senha.
          </p>

          <form method="POST" action="{{ route('password.email') }}">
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
                <input type="text" id="usuario" name="usuario" value="{{ old('usuario') }}" placeholder="seu.nome" autofocus autocapitalize="off" autocorrect="off">
                <span class="usuario-dominio" id="usuario-dominio">@aluno.ifsc.edu.br</span>
              </div>
            </div>

            <div class="form-group" id="campo-email" style="display:none">
              <label for="email">E-mail <span class="required">*</span></label>
              <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="seu@email.com">
            </div>

            <div class="form-actions" style="justify-content:stretch">
              <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Enviar link de redefinição</button>
            </div>
          </form>

          <div class="login-footer">
            <a href="{{ route('login') }}">← Voltar para o login</a>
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

    var perfilAtual = perfilInput.value;
    tabs.forEach(function(tab){
      if (tab.dataset.perfil === perfilAtual) selecionar(tab);
    });
  })();
  </script>
</body>
</html>
