<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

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
        'meses_para_doacao',
        'encontrado_em',
    ];

    protected function casts(): array
    {
        return [
            'encontrado_em' => 'datetime',
            'meses_para_doacao' => 'integer',
        ];
    }

    /** Quando o item passou a ficar sob custódia. */
    public function inicioCustodia(): Carbon
    {
        return $this->encontrado_em ?? $this->item->data_ocorrencia;
    }

    /** Primeiro dia em que o item pode ser doado/descartado. */
    public function limiteDoacao(): Carbon
    {
        return $this->inicioCustodia()->copy()->addMonthsNoOverflow($this->meses_para_doacao ?: 6);
    }

    /** Dias que o item ficou (ou está) sob custódia até $ate (padrão: agora). */
    public function diasEmCustodia(?Carbon $ate = null): int
    {
        return max(0, (int) $this->inicioCustodia()->diffInDays($ate ?? now()));
    }

    /** O item foi cadastrado já como encontrado (a data do achado é a data da ocorrência)? */
    public function achadoNoCadastro(): bool
    {
        return $this->encontrado_em === null || $this->encontrado_em->equalTo($this->item->data_ocorrencia);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function responsavel()
    {
        return $this->belongsTo(User::class, 'responsavel_id');
    }
}
