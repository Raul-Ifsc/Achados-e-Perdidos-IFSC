<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\LdapAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request, LdapAuthService $ldap)
    {
        $dados = $request->validate([
            'perfil' => ['required', 'in:aluno,servidor,responsavel'],
            'usuario' => ['required_unless:perfil,responsavel', 'nullable', 'string', 'max:100'],
            'email' => ['required_if:perfil,responsavel', 'nullable', 'email'],
            'password' => ['required'],
        ]);

        if ($dados['perfil'] === 'responsavel') {
            // Responsável não segue domínio institucional fixo (normalmente
            // é alguém de fora do IFSC) - usa o e-mail completo digitado.
            $email = mb_strtolower(trim($dados['email']));
        } else {
            // Simulação do login institucional (LDAP) para fins de TCC: o
            // usuário digita só a parte antes do "@" (como no Moodle/SIGAA),
            // e aqui completamos com o domínio conforme o perfil escolhido.
            // Em produção, isso seria substituído pelo bind LDAP real - ver
            // App\Services\LdapAuthService.
            $dominio = $dados['perfil'] === 'servidor' ? '@ifsc.edu.br' : '@aluno.ifsc.edu.br';
            $email = mb_strtolower(trim($dados['usuario'])).$dominio;
        }

        if (! $ldap->attempt($email, $dados['password'])) {
            throw ValidationException::withMessages([
                'usuario' => 'Usuário ou senha institucional inválidos.',
            ]);
        }

        Session::regenerate();

        return redirect()->intended(route('itens.index'));
    }

    public function destroy(Request $request)
    {
        auth()->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
