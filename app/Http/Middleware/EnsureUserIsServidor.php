<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restringe uma rota a qualquer servidor (comum ou administrador): cadastro
 * de itens, edição de registros e gerenciamento de reivindicações. O que é
 * só do administrador usa o middleware "administrador".
 */
class EnsureUserIsServidor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->user()->isServidor()) {
            abort(403, 'Ação exclusiva de servidores.');
        }

        return $next($request);
    }
}
