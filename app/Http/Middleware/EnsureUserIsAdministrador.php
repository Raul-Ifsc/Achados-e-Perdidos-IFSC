<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restringe uma rota ao servidor administrador: ver todos os usuários,
 * cadastrar/gerenciar responsáveis e promover servidores. O servidor
 * comum (rota "servidor") só gerencia itens.
 */
class EnsureUserIsAdministrador
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->user()->isAdministrador()) {
            abort(403, 'Ação exclusiva de servidores administradores.');
        }

        return $next($request);
    }
}
