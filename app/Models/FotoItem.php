<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class FotoItem extends Model
{
    use HasUuids;

    protected $table = 'foto_itens';

    public $timestamps = false;

    protected $fillable = [
        'item_id',
        'caminho',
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
