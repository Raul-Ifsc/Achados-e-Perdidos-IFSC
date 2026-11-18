<?php

namespace App\Console\Commands;

use App\Models\FotoItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class LimparFotosOrfas extends Command
{
    protected $signature = 'fotos:limpar';

    protected $description = 'Apaga do disco as fotos que não pertencem mais a nenhum item';

    public function handle(): int
    {
        $disco = Storage::disk(config('filesystems.fotos_disk'));
        $emUso = FotoItem::pluck('caminho')->all();
        $orfas = array_values(array_diff($disco->files('itens'), $emUso));

        $disco->delete($orfas);
        $this->info(count($orfas).' foto(s) removida(s).');

        return self::SUCCESS;
    }
}
