<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

/**
 * Serve as fotos dos itens diretamente pelo Laravel, lendo do disco
 * "public" (storage/app/public). Evita depender do link simbólico
 * criado por "php artisan storage:link" — no Windows, criar esse link
 * exige privilégios de administrador, e sem ele as imagens dão 404.
 * Assim, as fotos funcionam em qualquer sistema, sem configuração extra.
 */
class FotoController extends Controller
{
    public function show(string $caminho)
    {
        if (! Storage::disk('public')->exists($caminho)) {
            abort(404);
        }

        return Storage::disk('public')->response($caminho);
    }
}
