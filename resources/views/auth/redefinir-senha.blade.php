<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Definir Senha - Achados e Perdidos IFSC Tubarão</title>
<meta name="csrf-token" content="{{ csrf_token() }}">
<link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
<link href="{{ asset('css/app.css') }}" rel="stylesheet"/>
<style>
  .login-wrap { min-height:100vh; display:flex; align-items:center; justify-content:center; background:var(--bg); padding:24px 12px; }
  .login-panel { width:100%; max-width:380px; }
  .login-title { text-align:center; margin-bottom:18px; }
  .login-title strong { display:block; font-size:16px; color:var(--green-dark); }
  .login-title small { color:var(--muted); font-size:12.5px; }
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
          <span class="panel__title">Definir Nova Senha</span>
        </div>
        <div class="panel__body">

          @if ($errors->any())
            <div class="info-note amber" style="margin-bottom:14px">
              <span>{{ $errors->first() }}</span>
            </div>
          @endif

          <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="form-group">
              <label for="email">E-mail <span class="required">*</span></label>
              <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required autofocus>
            </div>
            <div class="form-group">
              <label for="password">Nova senha <span class="required">*</span></label>
              <input type="password" id="password" name="password" required minlength="6" autocomplete="new-password">
              <div class="field-hint">Mínimo de 6 caracteres.</div>
            </div>
            <div class="form-group">
              <label for="password_confirmation">Confirmar nova senha <span class="required">*</span></label>
              <input type="password" id="password_confirmation" name="password_confirmation" required minlength="6" autocomplete="new-password">
            </div>

            <div class="form-actions" style="justify-content:stretch">
              <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Salvar nova senha</button>
            </div>
          </form>

        </div>
      </div>
    </div>
  </div>
  <script src="{{ asset('js/senha.js') }}"></script>
</body>
</html>
