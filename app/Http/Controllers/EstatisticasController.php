<?php

namespace App\Http\Controllers;

use App\Enums\StatusItem;
use App\Enums\StatusReivindicacao;
use App\Models\Item;
use App\Models\ItemEncontrado;
use App\Models\Reivindicacao;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Aba "Estatísticas" (servidores): situação atual dos itens e movimentação
 * mês a mês (perdidos, encontrados, devolvidos e doados/descartados).
 *
 * Os números mensais saem das datas de cada evento:
 *  - perdidos: quando o item foi registrado como perdido (não conta o item
 *    já cadastrado como encontrado);
 *  - encontrados: quando o item passou a ficar sob custódia;
 *  - devolvidos e doados/descartados: quando o item recebeu esse status
 *    (depois disso ele não muda mais, então a última atualização é a data).
 */
class EstatisticasController extends Controller
{
    private const PERIODOS = [6, 12, 24];

    public function index(Request $request)
    {
        $qtdMeses = (int) $request->query('meses', 12);
        if (! in_array($qtdMeses, self::PERIODOS, true)) {
            $qtdMeses = 12;
        }

        $inicio = now()->startOfMonth()->subMonths($qtdMeses - 1);

        // Um mês por posição, mesmo os sem nenhum item (ficam com zero).
        $meses = collect(range(0, $qtdMeses - 1))->map(function (int $i) use ($inicio) {
            $mes = $inicio->copy()->addMonthsNoOverflow($i);

            return ['chave' => $mes->format('Y-m'), 'rotulo' => $mes->locale('pt_BR')->isoFormat('MMM/YY')];
        });

        $series = [
            'perdidos' => ['rotulo' => 'Perdidos', 'valores' => $this->porMes($this->datasPerdidos($inicio), $meses)],
            'encontrados' => ['rotulo' => 'Encontrados', 'valores' => $this->porMes(
                ItemEncontrado::where('encontrado_em', '>=', $inicio)->pluck('encontrado_em'), $meses
            )],
            'devolvidos' => ['rotulo' => 'Devolvidos', 'valores' => $this->porMes(
                Item::where('status', StatusItem::DEVOLVIDO)->where('updated_at', '>=', $inicio)->pluck('updated_at'), $meses
            )],
            'doados' => ['rotulo' => 'Doados/Descartados', 'valores' => $this->porMes(
                Item::where('status', StatusItem::DOADO)->where('updated_at', '>=', $inicio)->pluck('updated_at'), $meses
            )],
        ];

        $maximo = collect($series)->flatMap(fn ($s) => $s['valores'])->max() ?: 0;

        // Situação atual (todos os itens, de qualquer época).
        $porStatus = Item::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $contagem = fn (StatusItem $s) => (int) ($porStatus[$s->value] ?? 0);
        $totalItens = (int) $porStatus->sum();

        $jaEncontrados = $contagem(StatusItem::ENCONTRADO) + $contagem(StatusItem::DEVOLVIDO) + $contagem(StatusItem::DOADO);

        $porReivindicacao = Reivindicacao::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('estatisticas.index', [
            'qtdMeses' => $qtdMeses,
            'periodos' => self::PERIODOS,
            'meses' => $meses,
            'series' => $series,
            'maximo' => $maximo,
            'atuais' => [
                'total' => $totalItens,
                'perdido' => $contagem(StatusItem::PERDIDO),
                'encontrado' => $contagem(StatusItem::ENCONTRADO),
                'devolvido' => $contagem(StatusItem::DEVOLVIDO),
                'doado' => $contagem(StatusItem::DOADO),
            ],
            // Dos itens que já foram encontrados, quantos % voltaram para o dono.
            'taxaDevolucao' => $jaEncontrados > 0 ? round($contagem(StatusItem::DEVOLVIDO) / $jaEncontrados * 100) : null,
            'mediaDiasAteDevolucao' => $this->mediaDiasAteDevolucao(),
            'prazoVencido' => $this->itensComPrazoVencido(),
            'reivindicacoes' => [
                'pendente' => (int) ($porReivindicacao[StatusReivindicacao::PENDENTE->value] ?? 0),
                'aprovada' => (int) ($porReivindicacao[StatusReivindicacao::APROVADA->value] ?? 0),
                'recusada' => (int) ($porReivindicacao[StatusReivindicacao::RECUSADA->value] ?? 0),
            ],
            'locais' => Item::query()
                ->selectRaw('local, count(*) as total')
                ->whereNotNull('local')->where('local', '!=', '')
                ->where('created_at', '>=', $inicio)
                ->groupBy('local')->orderByDesc('total')->orderBy('local')
                ->limit(6)->get(),
        ]);
    }

    /** Datas em que itens foram registrados como perdidos (exclui os já cadastrados como encontrados). */
    private function datasPerdidos(Carbon $inicio): Collection
    {
        return Item::query()
            ->with('itemEncontrado:id,item_id,encontrado_em')
            ->where('created_at', '>=', $inicio)
            ->get(['id', 'created_at', 'data_ocorrencia'])
            ->reject(fn (Item $item) => $item->itemEncontrado?->encontrado_em?->equalTo($item->data_ocorrencia))
            ->pluck('created_at');
    }

    /** Conta quantas datas caem em cada mês da lista; devolve [valor do mês 1, valor do mês 2, ...]. */
    private function porMes(Collection $datas, Collection $meses): array
    {
        $contagem = $datas->countBy(fn ($data) => Carbon::parse($data)->format('Y-m'));

        return $meses->map(fn (array $mes) => (int) ($contagem[$mes['chave']] ?? 0))->all();
    }

    /** Média de dias entre o item ficar sob custódia e ser devolvido (null se ainda não houve devolução). */
    private function mediaDiasAteDevolucao(): ?int
    {
        $dias = Item::query()
            ->with('itemEncontrado:id,item_id,encontrado_em')
            ->where('status', StatusItem::DEVOLVIDO)
            ->get(['id', 'updated_at'])
            ->map(fn (Item $item) => $item->itemEncontrado?->encontrado_em
                ? max(0, (int) $item->itemEncontrado->encontrado_em->diffInDays($item->updated_at))
                : null)
            ->filter(fn ($d) => $d !== null);

        return $dias->isEmpty() ? null : (int) round($dias->avg());
    }

    /** Itens ainda encontrados cujo prazo para doação/descarte já passou. */
    private function itensComPrazoVencido(): int
    {
        return Item::query()
            ->with('itemEncontrado')
            ->where('status', StatusItem::ENCONTRADO)
            ->get()
            ->filter(function (Item $item) {
                $custodia = $item->itemEncontrado;
                if (! $custodia) {
                    return false;
                }
                $custodia->setRelation('item', $item);

                return $custodia->limiteDoacao()->lte(now());
            })
            ->count();
    }
}
