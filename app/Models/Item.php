<?php

namespace App\Models;

use App\Enums\StatusItem;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use App\Support\Busca;
use Illuminate\Database\Eloquent\Builder;

/**
 * Objeto perdido ou encontrado (classe central do domínio).
 */
class Item extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'itens';

    protected $fillable = [
        'nome',
        'descricao',
        'status',
        'data_ocorrencia',
        'local',
        'usuario_id',
        'dono_id',
    ];

    protected static function booted(): void
    {
        // Ao excluir o item, apaga também os arquivos das fotos (as linhas somem por cascata no banco).
        static::deleting(function (Item $item) {
            $caminhos = $item->fotos()->pluck('caminho')->all();
            Storage::disk(config('filesystems.fotos_disk'))->delete($caminhos);
        });
    }

    protected function casts(): array
    {
        return [
            'status' => StatusItem::class,
            'data_ocorrencia' => 'datetime',
        ];
    }

    /** Quem cadastrou o registro (aluno que perdeu, ou servidor que achou). */
    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /** Dono confirmado do item, definido após aprovação de reivindicação. */
    public function dono()
    {
        return $this->belongsTo(User::class, 'dono_id');
    }

    /** Dados de custódia física, quando status = ENCONTRADO. */
    public function itemEncontrado()
    {
        return $this->hasOne(ItemEncontrado::class);
    }

    public function fotos()
    {
        return $this->hasMany(FotoItem::class);
    }

    public function historico()
    {
        return $this->hasMany(HistoricoItem::class)->latest();
    }

    public function reivindicacoes()
    {
        return $this->hasMany(Reivindicacao::class)->latest();
    }

    /**
     * Filtros da tela de busca. O texto digitado casa apenas no INÍCIO de
     * uma palavra (não em qualquer trecho no meio, ex.: "ca" encontra
     * "Caneta", mas não "cabo" em "...marca aparente"). A busca é
     * primariamente pelo NOME do item: se algum nome corresponder ao
     * termo, a descrição é ignorada; a descrição só entra como critério
     * de busca quando nenhum item tem esse termo no nome.
     */
    public function scopeFiltro(Builder $query, array $filtros): Builder
    {
        $query
            ->when($filtros['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->when($filtros['local_guarda'] ?? null, fn (Builder $q, $guarda) => $q->whereHas('itemEncontrado', fn (Builder $i) => $i->where('local_guarda', $guarda)))
            ->when($filtros['data'] ?? null, fn (Builder $q, $data) => $q->whereDate('data_ocorrencia', '>=', $data));

        $texto = trim((string) ($filtros['descricao'] ?? ''));

        if (mb_strlen($texto) < 2) {
            return $query;
        }

        $termo = Busca::escapar($texto);

        $casaNoNome = function (Builder $q) use ($termo) {
            Busca::like($q, 'nome', "{$termo}%");
            Busca::like($q, 'nome', "% {$termo}%", 'or');
        };

        $existeNoNome = (clone $query)->where($casaNoNome)->exists();

        if ($existeNoNome) {
            return $query->where($casaNoNome);
        }

        // Nenhum item tem esse termo no nome: usa a descrição como recurso secundário.
        return $query->where(function (Builder $q) use ($termo, $casaNoNome) {
            $q->where($casaNoNome);
            Busca::like($q, 'descricao', "{$termo}%", 'or');
            Busca::like($q, 'descricao', "% {$termo}%", 'or');
        });
    }

    public function registrarHistorico(string $tipoEvento, string $descricao): HistoricoItem
    {
        return $this->historico()->create([
            'tipo_evento' => $tipoEvento,
            'descricao' => $descricao,
        ]);
    }
}
