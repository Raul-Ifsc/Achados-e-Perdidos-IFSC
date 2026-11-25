<?php

namespace App\Http\Controllers;

use App\Enums\TipoUsuario;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Cadastro de contas de Responsável, vinculadas a um ou mais Alunos.
 * Exclusivo do servidor administrador (ver rota) - o próprio responsável não
 * se autocadastra. Diferente de Aluno/Servidor, o e-mail do Responsável
 * não precisa ser institucional (normalmente é alguém de fora do IFSC).
 * O servidor não define a senha: ao cadastrar, o sistema envia um link
 * de redefinição de senha para o responsável definir a própria senha.
 */
class ResponsavelController extends Controller
{
    public function create(Request $request)
    {
        // Se o formulário voltou com erro de validação, recupera os alunos
        // que já tinham sido escolhidos no pop-up de pesquisa.
        $idsAntigos = array_filter((array) $request->old('aluno_ids', []), fn ($id) => is_string($id) && Str::isUuid($id));

        $alunosSelecionados = User::whereIn('id', $idsAntigos)
            ->where('tipo', TipoUsuario::ALUNO)
            ->orderBy('nome')
            ->get();

        return view('responsaveis.cadastro', ['alunosSelecionados' => $alunosSelecionados]);
    }

    public function store(Request $request)
    {
        // E-mail sempre em minúsculas (no PostgreSQL "A@x.com" e "a@x.com" seriam contas diferentes).
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:usuarios,email'],
            'aluno_ids' => ['required', 'array', 'min:1'],
            'aluno_ids.*' => ['uuid', 'exists:usuarios,id'],
        ], [
            'email.unique' => 'Já existe uma conta com esse e-mail.',
            'aluno_ids.required' => 'Selecione pelo menos um aluno vinculado a este responsável.',
        ]);

        $alunos = User::whereIn('id', $dados['aluno_ids'])->where('tipo', TipoUsuario::ALUNO)->get();
        if ($alunos->isEmpty()) {
            throw ValidationException::withMessages(['aluno_ids' => 'Selecione pelo menos um aluno válido.']);
        }

        $responsavel = User::create([
            'nome' => $dados['nome'],
            'email' => $dados['email'],
            'password' => null,
            'tipo' => TipoUsuario::RESPONSAVEL,
        ]);

        $responsavel->alunosVinculados()->attach($alunos->pluck('id'));

        // Sem senha definida ainda: envia o link para o responsável criar
        // a própria senha (mesmo fluxo de "esqueci minha senha").
        Password::sendResetLink(['email' => $responsavel->email]);

        $nomesAlunos = $alunos->pluck('nome')->implode(', ');

        return redirect()->route('responsaveis.create')->with(
            'sucesso',
            "Responsável \"{$responsavel->nome}\" cadastrado e vinculado a: {$nomesAlunos}. Um e-mail foi enviado para ele(a) definir a senha."
        );
    }

    /** Liga um responsável já cadastrado a mais alunos (os vínculos atuais são mantidos). */
    public function vincular(Request $request, User $responsavel)
    {
        abort_unless($responsavel->isResponsavel(), 404);

        $dados = $request->validate([
            'aluno_ids' => ['required', 'array', 'min:1'],
            'aluno_ids.*' => ['uuid'],
        ], [
            'aluno_ids.required' => 'Selecione pelo menos um aluno.',
        ]);

        $ids = User::whereIn('id', $dados['aluno_ids'])->where('tipo', TipoUsuario::ALUNO)->pluck('id');

        if ($ids->isEmpty()) {
            throw ValidationException::withMessages(['aluno_ids' => 'Selecione pelo menos um aluno válido.']);
        }

        $resultado = $responsavel->alunosVinculados()->syncWithoutDetaching($ids);
        $novos = count($resultado['attached']);

        return back()->with('sucesso', $novos > 0
            ? "{$novos} aluno(s) vinculado(s) a {$responsavel->nome}."
            : 'Os alunos selecionados já estavam vinculados a este responsável.');
    }
}
