<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Notificação interna exibida ao usuário (paralela ao e-mail enviado
 * via App\Mail), permitindo consultar o histórico de avisos no sistema.
 */
class Notificacao extends Model
{
    use HasUuids;

    protected $table = 'notificacoes';

    public $timestamps = false;

    protected $fillable = [
        'usuario_id',
        'mensagem',
        'lida',
    ];

    protected function casts(): array
    {
        return [
            'lida' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
