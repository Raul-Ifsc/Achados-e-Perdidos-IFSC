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

    /** Descrição sem nomes de terceiros para quem não é servidor (LGPD). */
    public function descricaoPara(User $usuario): string
    {
        if ($usuario->isServidor()) {
            return $this->descricao;
        }

        return match ($this->tipo_evento) {
            'reivindicacao_aprovada' => 'Reivindicação aprovada',
            'dono_definido', 'devolucao' => 'Item devolvido ao proprietário',
            'dono_automatico' => 'Item atribuído ao aluno que o cadastrou',
            default => $this->descricao,
        };
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
