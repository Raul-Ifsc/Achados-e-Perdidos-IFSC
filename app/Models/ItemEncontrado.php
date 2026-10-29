<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Dados de custódia física de um item com status ENCONTRADO
 * (relação 1:1 com Item, conforme o DER do relatório técnico).
 */
class ItemEncontrado extends Model
{
    use HasUuids;

    protected $table = 'item_encontrados';

    protected $fillable = [
        'item_id',
        'local_guarda',
        'responsavel_id',
    ];

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function responsavel()
    {
        return $this->belongsTo(User::class, 'responsavel_id');
    }
}
