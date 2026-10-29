<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Log de auditoria das transições de estado de um item
 * ("Item cadastrado no sistema", "Status definido como Encontrado", etc.).
 */
class HistoricoItem extends Model
{
    use HasUuids;

    protected $table = 'historico_itens';

    public $timestamps = false;

    protected $fillable = [
        'item_id',
        'tipo_evento',
        'descricao',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
