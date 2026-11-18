<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class PasswordResetLinkController extends Controller
{
    public function create()
    {
        return view('auth.esqueci-senha');
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'perfil' => ['required', 'in:aluno,servidor,responsavel'],
            'usuario' => ['required_unless:perfil,responsavel', 'nullable', 'string', 'max:100'],
            'email' => ['required_if:perfil,responsavel', 'nullable', 'email'],
        ]);

        if ($dados['perfil'] === 'responsavel') {
            $email = mb_strtolower(trim($dados['email']));
        } else {
            $dominio = $dados['perfil'] === 'servidor' ? '@ifsc.edu.br' : '@aluno.ifsc.edu.br';
            $email = mb_strtolower(trim($dados['usuario'])).$dominio;
        }

        // Por segurança, a mensagem de sucesso é a mesma exista ou não a
        // conta - assim não é possível "descobrir" quais e-mails estão
        // cadastrados só tentando recuperar a senha deles.
        Password::sendResetLink(['email' => $email]);

        return back()->with('sucesso', 'Se existir uma conta com esse e-mail, enviamos um link para definir a senha.');
    }
}
