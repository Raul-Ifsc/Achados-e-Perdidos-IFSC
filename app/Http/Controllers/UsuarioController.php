<?php

namespace App\Http\Controllers;

use App\Enums\TipoUsuario;
use App\Models\User;
use App\Notifications\AvisoNotification;
use App\Support\Busca;
use Illuminate\Http\Request;

/**
 * Consulta de usuários do sistema.
 *
 * A mesma lista serve a duas telas:
 *  - a página "Usuários" (modo normal), só do servidor administrador;
 *  - o pop-up de pesquisa de alunos (modo "selecao", chamado por
 *    JavaScript com ?parcial=1, que devolve só a lista, sem o layout),
 *    liberado a todo servidor porque é usado para devolver um item.
 */
class UsuarioController extends Controller
{
    public function index(Request $request)
    {
        $tipo = TipoUsuario::tryFrom((string) $request->query('tipo'))?->value;
        $busca = trim((string) $request->query('busca', ''));
        $modoSelecao = $request->query('modo') === 'selecao';

        // Servidor comum só enxerga alunos, e apenas dentro do pop-up de seleção.
        if (! $request->user()->isAdministrador()) {
            abort_unless($modoSelecao, 403, 'Ação exclusiva de servidores administradores.');
            $tipo = TipoUsuario::ALUNO->value;
        }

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

    /** Promove um servidor comum a servidor administrador (rota exclusiva do administrador). */
    public function promover(User $usuario)
    {
        abort_unless($usuario->isServidor(), 404);

        if ($usuario->administrador) {
            return back()->with('sucesso', "{$usuario->nome} já é servidor administrador.");
        }

        $usuario->forceFill(['administrador' => true])->save();

        $usuario->notify(new AvisoNotification(
            'Você agora é servidor administrador',
            'Além de gerenciar os itens, você pode ver todos os usuários, cadastrar responsáveis e promover outros servidores.',
            route('usuarios.index'),
        ));

        return back()->with('sucesso', "{$usuario->nome} agora é servidor administrador.");
    }
}
