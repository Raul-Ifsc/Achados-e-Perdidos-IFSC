<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restringe uma rota ao perfil Responsável (tela "Meus Alunos").
 */
class EnsureUserIsResponsavel
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->user()->isResponsavel()) {
            abort(403, 'Ação exclusiva de responsáveis.');
        }

        return $next($request);
    }
}
