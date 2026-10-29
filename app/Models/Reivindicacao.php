<?php

namespace App\Models;

use App\Enums\StatusReivindicacao;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Registro de interesse ("É meu") de um aluno sobre um item encontrado.
 * Passa pelo fluxo antifraude: justificativa -> análise do servidor -> decisão.
 */
class Reivindicacao extends Model
{
    use HasUuids;

    protected $table = 'reivindicacoes';

    protected $fillable = [
        'item_id',
        'aluno_id',
        'justificativa',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusReivindicacao::class,
        ];
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function aluno()
    {
        return $this->belongsTo(User::class, 'aluno_id');
    }
}
