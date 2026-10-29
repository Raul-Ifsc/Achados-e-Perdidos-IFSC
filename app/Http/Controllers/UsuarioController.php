<?php

namespace App\Http\Controllers;

use App\Enums\TipoUsuario;
use App\Models\User;
use App\Support\Busca;
use Illuminate\Http\Request;

/**
 * Consulta de usuários do sistema. Exclusivo do perfil Servidor (ver rota).
 *
 * A mesma lista serve a duas telas:
 *  - a página "Usuários" (modo normal);
 *  - o pop-up de pesquisa de alunos (modo "selecao", chamado por
 *    JavaScript com ?parcial=1, que devolve só a lista, sem o layout).
 */
class UsuarioController extends Controller
{
    public function index(Request $request)
    {
        $tipo = TipoUsuario::tryFrom((string) $request->query('tipo'))?->value;
        $busca = trim((string) $request->query('busca', ''));
        $modoSelecao = $request->query('modo') === 'selecao';

        $usuarios = User::query()
            ->with(['alunosVinculados', 'responsaveisVinculados'])
            ->when($tipo, fn ($q) => $q->where('tipo', $tipo))
            ->when($busca !== '', function ($q) use ($busca) {
                $termo = Busca::escapar($busca);
                $q->where(function ($q2) use ($termo) {
                    Busca::like($q2, 'nome', "%{$termo}%");
                    Busca::like($q2, 'email', "%{$termo}%", 'or');
                    Busca::like($q2, 'matricula', "%{$termo}%", 'or');
                    Busca::like($q2, 'siape', "%{$termo}%", 'or');
                });
            })
            ->orderBy('tipo')
            ->orderBy('nome')
            ->paginate($modoSelecao ? 8 : 15)
            ->withQueryString();

        $dados = [
            'usuarios' => $usuarios,
            'tipoSelecionado' => $tipo,
            'busca' => $busca,
            'tipoOpcoes' => TipoUsuario::cases(),
            'modoSelecao' => $modoSelecao,
            'multiplo' => $request->boolean('multiplo'),
        ];

        if ($request->boolean('parcial')) {
            return view('usuarios._lista', $dados);
        }

        return view('usuarios.index', $dados);
    }
}
