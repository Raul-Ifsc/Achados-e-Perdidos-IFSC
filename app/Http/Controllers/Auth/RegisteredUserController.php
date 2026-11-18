<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Cadastro de conta local - exclusivo para Aluno e Servidor (Responsável
 * é cadastrado só pelo Servidor, em tela própria - ver ResponsavelController).
 *
 * O e-mail institucional é garantido pela própria estrutura do formulário:
 * a pessoa só digita o usuário (antes do "@"), e o domínio
 * (@aluno.ifsc.edu.br ou @ifsc.edu.br) é fixado conforme o perfil
 * escolhido - não é possível cadastrar outro domínio por aqui.
 */
class RegisteredUserController extends Controller
{
    public function create()
    {
        return view('auth.registrar');
    }

    public function store(Request $request)
    {
        // A matrícula é gravada só com os dígitos.
        $request->merge(['matricula' => preg_replace('/\D/', '', (string) $request->input('matricula'))]);

        $dados = $request->validate([
            'nome' => ['required', 'string', 'min:3', 'max:150'],
            'perfil' => ['required', 'in:aluno,servidor'],
            'usuario' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9._-]+$/'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'matricula' => ['required_if:perfil,aluno', 'nullable', 'digits:12', Rule::unique('usuarios', 'matricula')],
            'siape' => ['required_if:perfil,servidor', 'nullable', 'string', 'max:20'],
            'setor' => ['required_if:perfil,servidor', 'nullable', 'string', 'max:100'],
        ], [
            'usuario.regex' => 'Use apenas letras, números, ponto, hífen ou underline (sem "@" ou domínio).',
            'matricula.required_if' => 'Informe sua matrícula.',
            'matricula.digits' => 'A matrícula deve ter 12 dígitos (ex.: 202410003814).',
            'matricula.unique' => 'Já existe uma conta com essa matrícula.',
            'siape.required_if' => 'Informe seu SIAPE.',
            'setor.required_if' => 'Informe seu setor.',
            'password.confirmed' => 'A confirmação de senha não confere.',
            'password.min' => 'A senha precisa ter pelo menos 6 caracteres.',
        ]);

        $dominio = $dados['perfil'] === 'servidor' ? '@ifsc.edu.br' : '@aluno.ifsc.edu.br';
        $email = mb_strtolower(trim($dados['usuario'])).$dominio;

        if (User::where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'usuario' => 'Já existe uma conta com esse usuário.',
            ]);
        }

        $user = User::create([
            'nome' => $dados['nome'],
            'email' => $email,
            'password' => Hash::make($dados['password']),
            'tipo' => $dados['perfil'],
            'matricula' => $dados['perfil'] === 'aluno' ? $dados['matricula'] : null,
            'siape' => $dados['perfil'] === 'servidor' ? $dados['siape'] : null,
            'setor' => $dados['perfil'] === 'servidor' ? $dados['setor'] : null,
        ]);

        Auth::login($user);
        Session::regenerate();

        return redirect()->route('itens.index')->with('sucesso', "Conta criada com sucesso! Bem-vindo(a), {$user->nome}.");
    }
}
