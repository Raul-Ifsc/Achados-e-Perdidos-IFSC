<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

/** Serve as fotos dos itens pelo Laravel, lendo do disco configurado em FOTOS_DISK. */
class FotoController extends Controller
{
    public function show(string $caminho)
    {
        $disco = Storage::disk(config('filesystems.fotos_disk'));

        if (! str_starts_with($caminho, 'itens/') || ! $disco->exists($caminho)) {
            abort(404);
        }

        return $disco->response($caminho, null, ['Cache-Control' => 'private, max-age=86400']);
    }
}
