<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restringe uma rota ao perfil Servidor (cadastro de itens encontrados,
 * edição de registros, gerenciamento de reivindicações), conforme as
 * permissões descritas no relatório técnico e no protótipo de interface.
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
