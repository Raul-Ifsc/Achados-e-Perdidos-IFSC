<?php

namespace App\Http\Controllers;

use App\Enums\StatusItem;
use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Models\Item;
use App\Enums\TipoUsuario;
use App\Models\ItemEncontrado;
use App\Models\User;
use App\Services\ItemMatchService;
use App\Services\ReivindicacaoService;
use App\Support\Avisos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ItemController extends Controller
{
    private const LOCAIS = [
        'Sala de Aula', 'Laboratório de Informática', 'Biblioteca', 'Refeitório',
        'Corredor', 'Área Externa', 'Coordenação', 'Portaria',
    ];

    /** Único local de guarda física: todo item encontrado fica na Coordenadoria Pedagógica. */
    private const LOCAL_GUARDA = 'Coordenadoria Pedagógica';

    /** Prazo padrão (em meses) até um item encontrado poder ser doado/descartado; o servidor pode escolher outro. */
    private const PRAZO_PADRAO_MESES = 6;

    /**
     * Página "Buscar Item": listagem com filtros de descrição, status,
     * local de guarda e data, disponível para ambos os perfis (aluno e servidor).
     */
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', 'in:perdido,encontrado,devolvido,doado'],
            'data' => ['nullable', 'date'],
        ]);

        $filtros = $request->only(['descricao', 'status', 'local_guarda', 'data']);

        $itens = Item::query()
            ->with(['itemEncontrado', 'usuario', 'fotos'])
            ->filtro($filtros)
            ->orderByDesc('data_ocorrencia')
            ->paginate(10)
            ->withQueryString();

        // Locais de guarda para o filtro: o atual mais os que já constam em itens antigos.
        $locaisGuarda = ItemEncontrado::query()->distinct()->pluck('local_guarda')
            ->push(self::LOCAL_GUARDA)->unique()->sort()->values()->all();

        $meusItens = auth()->user()
            ->itensCadastrados()
            ->with('fotos')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('itens.busca', [
            'itens' => $itens,
            'filtros' => $filtros,
            'locaisGuarda' => $locaisGuarda,
            'meusItens' => $meusItens,
            'statusOpcoes' => StatusItem::cases(),
        ]);
    }

    /**
     * Página "Cadastrar Item". Alunos só registram itens perdidos; servidores
     * escolhem entre "Perdi um item" (perdido) e "Encontrei um item" (encontrado,
     * com custódia e prazo para doação).
     */
    public function create()
    {
        return view('itens.cadastro', [
            'item' => null,
            'locais' => self::LOCAIS,
            'localGuarda' => self::LOCAL_GUARDA,
            'prazoPadrao' => self::PRAZO_PADRAO_MESES,
        ]);
    }

    public function store(StoreItemRequest $request)
    {
        $dados = $request->validated();
        $user = $request->user();

        $status = $user->isAluno() ? StatusItem::PERDIDO->value : $dados['status'];

        $item = Item::create([
            'nome' => $dados['nome'],
            'descricao' => $dados['descricao'],
            'status' => $status,
            'data_ocorrencia' => $dados['data_ocorrencia'],
            'local' => $dados['local'] ?? null,
            'usuario_id' => $user->id,
        ]);

        $totalFotos = 0;
        if ($request->hasFile('fotos')) {
            foreach ($request->file('fotos') as $foto) {
                $caminho = $foto->store('itens', config('filesystems.fotos_disk'));
                $item->fotos()->create(['caminho' => $caminho]);
                $totalFotos++;
            }
        }

        $item->registrarHistorico('cadastro', 'Item cadastrado no sistema');

        if ($user->isServidor() && $status === StatusItem::ENCONTRADO->value) {
            $meses = (int) $dados['meses_para_doacao'];
            ItemEncontrado::create([
                'item_id' => $item->id,
                'local_guarda' => self::LOCAL_GUARDA,
                'responsavel_id' => $user->id,
                'meses_para_doacao' => $meses,
                'encontrado_em' => $dados['data_ocorrencia'],
            ]);
            $item->registrarHistorico(
                'status_encontrado',
                'Item encontrado - em custódia na '.self::LOCAL_GUARDA.' (prazo para doação/descarte: '.self::meses($meses).')'
            );
        }

        $mensagem = 'Item cadastrado com sucesso.';
        $mensagem .= $totalFotos > 0
            ? " {$totalFotos} foto(s) anexada(s)."
            : ' Nenhuma foto foi anexada.';

        return redirect()->route('itens.index')->with('sucesso', $mensagem);
    }

    public function show(Item $item)
    {
        $item->load(['itemEncontrado.responsavel', 'fotos', 'historico', 'reivindicacoes.aluno', 'usuario', 'dono']);

        // O responsável reivindica em nome de um dos alunos vinculados a ele.
        $user = auth()->user();
        $alunosVinculados = $user->isResponsavel()
            ? $user->alunosVinculados()->orderBy('nome')->get()
            : collect();

        return view('itens.show', [
            'item' => $item,
            'alunosVinculados' => $alunosVinculados,
            'voltar' => $this->urlParaVoltar(),
        ]);
    }

    /**
     * Destino da seta "Voltar" da página de detalhes: se a pessoa veio da
     * busca (com filtros) ou da lista de próximos da doação, volta para lá
     * exatamente como estava; caso contrário, volta para a busca.
     */
    private function urlParaVoltar(): string
    {
        $anterior = url()->previous();
        $caminho = parse_url($anterior, PHP_URL_PATH);

        $permitidos = [
            parse_url(route('itens.index'), PHP_URL_PATH),
            parse_url(route('itens.proximos-doacao'), PHP_URL_PATH),
        ];

        return in_array($caminho, $permitidos, true) ? $anterior : route('itens.index');
    }

    public function edit(Item $item)
    {
        if ($bloqueado = $this->itemFinalizado($item)) {
            return $bloqueado;
        }

        $item->load(['itemEncontrado', 'fotos']);

        return view('itens.cadastro', [
            'item' => $item,
            'locais' => self::LOCAIS,
            'localGuarda' => self::LOCAL_GUARDA,
            'prazoPadrao' => self::PRAZO_PADRAO_MESES,
        ]);
    }

    private function itemFinalizado(Item $item)
    {
        if (! $item->status->finalizado()) {
            return null;
        }

        return redirect()->route('itens.show', $item)
            ->withErrors(['item' => 'Itens devolvidos ou doados não podem mais ser alterados.']);
    }

    public function update(UpdateItemRequest $request, Item $item)
    {
        if ($bloqueado = $this->itemFinalizado($item)) {
            return $bloqueado;
        }

        $dados = $request->validated();

        // Item cadastrado já como encontrado: a data do achado acompanha a data editada.
        $custodia = $item->status === StatusItem::ENCONTRADO ? $item->itemEncontrado : null;
        $acompanhaData = $custodia?->achadoNoCadastro() ?? false;

        $item->update([
            'nome' => $dados['nome'],
            'descricao' => $dados['descricao'],
            'data_ocorrencia' => $dados['data_ocorrencia'],
            'local' => $dados['local'] ?? null,
        ]);

        if ($custodia) {
            $custodia->update([
                'local_guarda' => self::LOCAL_GUARDA,
                'responsavel_id' => $request->user()->id,
                'meses_para_doacao' => (int) $dados['meses_para_doacao'],
                'encontrado_em' => $acompanhaData ? $dados['data_ocorrencia'] : $custodia->encontrado_em,
            ]);
        }

        // Remove as fotos marcadas para exclusão
        $totalRemovidas = 0;
        if ($request->filled('remover_fotos')) {
            $fotosParaRemover = $item->fotos()->whereIn('id', $request->input('remover_fotos'))->get();
            foreach ($fotosParaRemover as $foto) {
                Storage::disk(config('filesystems.fotos_disk'))->delete($foto->caminho);
                $foto->delete();
                $totalRemovidas++;
            }
        }

        // Adiciona novas fotos enviadas
        $totalAdicionadas = 0;
        if ($request->hasFile('fotos')) {
            foreach ($request->file('fotos') as $foto) {
                $caminho = $foto->store('itens', config('filesystems.fotos_disk'));
                $item->fotos()->create(['caminho' => $caminho]);
                $totalAdicionadas++;
            }
        }

        $mensagem = 'Alterações salvas com sucesso.';
        if ($totalRemovidas > 0 || $totalAdicionadas > 0) {
            $mensagem .= ' Fotos: ';
            $partes = [];
            if ($totalAdicionadas > 0) {
                $partes[] = "{$totalAdicionadas} adicionada(s)";
            }
            if ($totalRemovidas > 0) {
                $partes[] = "{$totalRemovidas} removida(s)";
            }
            $mensagem .= implode(', ', $partes).'.';
        }

        return redirect()->route('itens.index')->with('sucesso', $mensagem);
    }

    /**
     * Item perdido que foi encontrado: passa a ficar sob custódia, com o prazo
     * (em meses) escolhido pelo servidor até poder ser doado/descartado.
     */
    public function marcarEncontrado(Request $request, Item $item)
    {
        $dados = $request->validate([
            'meses_para_doacao' => ['required', 'integer', 'min:1', 'max:24'],
        ], [
            'meses_para_doacao.required' => 'Informe o prazo para doação/descarte.',
            'meses_para_doacao.min' => 'O prazo deve ser de pelo menos 1 mês.',
            'meses_para_doacao.max' => 'O prazo deve ser de no máximo 24 meses.',
        ]);
        $meses = (int) $dados['meses_para_doacao'];

        $encontrado = DB::transaction(function () use ($item, $request, $meses) {
            $item = Item::whereKey($item->id)->lockForUpdate()->firstOrFail();

            if ($item->status !== StatusItem::PERDIDO) {
                return false;
            }

            $item->update(['status' => StatusItem::ENCONTRADO]);
            ItemEncontrado::updateOrCreate(
                ['item_id' => $item->id],
                [
                    'local_guarda' => self::LOCAL_GUARDA,
                    'responsavel_id' => $request->user()->id,
                    'meses_para_doacao' => $meses,
                    'encontrado_em' => now(),
                ]
            );
            $item->registrarHistorico(
                'status_encontrado',
                'Item encontrado - em custódia na '.self::LOCAL_GUARDA.' (prazo para doação/descarte: '.self::meses($meses).')'
            );

            return true;
        });

        if (! $encontrado) {
            return back()->withErrors(['item' => 'Só é possível registrar como encontrado um item que está como perdido.']);
        }

        // Item perdido cadastrado por um aluno: já é dele, sem "É meu".
        $item->refresh();
        $autor = $item->usuario;
        $avisouAluno = $autor?->isAluno() ?? false;
        if ($avisouAluno) {
            $this->atribuirAoAutor($item, $autor);
        }

        return redirect()->route('itens.show', $item)->with(
            'sucesso',
            "Item \"{$item->nome}\" registrado como encontrado.".($avisouAluno ? ' O aluno que o cadastrou foi avisado.' : '')
        );
    }

    private static function meses(int $n): string
    {
        return $n.($n === 1 ? ' mês' : ' meses');
    }

    private static function dias(int $n): string
    {
        return $n.($n === 1 ? ' dia' : ' dias');
    }

    /**
     * Atribui automaticamente ao aluno que cadastrou o item perdido, assim que
     * ele é encontrado, e avisa o aluno e seus responsáveis (sistema e e-mail).
     */
    private function atribuirAoAutor(Item $item, User $autor): void
    {
        $item->update(['dono_id' => $autor->id]);
        $item->registrarHistorico('dono_automatico', "Item atribuído automaticamente a {$autor->nome}, que o cadastrou como perdido");

        $local = self::LOCAL_GUARDA;

        Avisos::aluno(
            $autor,
            'Seu item foi encontrado',
            "O item \"{$item->nome}\", que você cadastrou como perdido, foi encontrado. Retire-o em: {$local}.",
            "O item \"{$item->nome}\", cadastrado como perdido por {$autor->nome}, foi encontrado. Pode ser retirado em: {$local}.",
            route('itens.show', $item),
        );
    }

    /**
     * Página "Itens Próximos da Doação": itens com status Encontrado,
     * ordenados pelos que estão em custódia há mais tempo primeiro —
     * ajuda o servidor a decidir o que já pode ser doado (regra de
     * negócio: prazo definido no cadastro, padrão de 6 meses, sem reivindicação aprovada).
     */
    public function proximosDoacao()
    {
        $itens = Item::query()
            ->with(['itemEncontrado.responsavel', 'fotos'])
            ->where('status', StatusItem::ENCONTRADO)
            ->orderBy('data_ocorrencia')
            ->get()
            ->map(function (Item $item) {
                $custodia = $item->itemEncontrado;
                $inicio = $custodia?->inicioCustodia() ?? $item->data_ocorrencia;
                $limite = $custodia?->limiteDoacao() ?? $inicio->copy()->addMonthsNoOverflow(self::PRAZO_PADRAO_MESES);

                $item->inicio_custodia = $inicio;
                $item->dias_em_custodia = max(0, (int) $inicio->diffInDays(now()));
                $item->dias_restantes_doacao = (int) ceil(now()->diffInDays($limite, false));

                return $item;
            })
            ->sortBy('dias_restantes_doacao')
            ->values();

        return view('itens.proximos-doacao', [
            'itens' => $itens,
            'prazoPadrao' => self::PRAZO_PADRAO_MESES,
        ]);
    }

    /** Doado/Descartado é um estado final: encerra também as reivindicações ainda pendentes. */
    public function marcarDoado(Item $item, ReivindicacaoService $reivindicacoes)
    {
        $dias = 0;
        $doado = DB::transaction(function () use ($item, $reivindicacoes, &$dias) {
            $item = Item::whereKey($item->id)->lockForUpdate()->firstOrFail();

            if ($item->status !== StatusItem::ENCONTRADO) {
                return false;
            }

            $dias = $item->itemEncontrado?->diasEmCustodia() ?? max(0, (int) $item->data_ocorrencia->diffInDays(now()));

            $item->update(['status' => StatusItem::DOADO]);
            $item->registrarHistorico('mudanca_status', 'Item doado/descartado após '.self::dias($dias).' sob custódia');
            $reivindicacoes->encerrarPendentes($item);

            return true;
        });

        if (! $doado) {
            return back()->withErrors(['item' => 'Só é possível doar/descartar itens com status Encontrado.']);
        }

        // Item cadastrado por um aluno: avisa o aluno e seus responsáveis.
        $autor = $item->usuario;
        if ($autor?->isAluno()) {
            Avisos::aluno(
                $autor,
                'Item doado/descartado',
                "O item \"{$item->nome}\", que você cadastrou como perdido, foi doado/descartado após ".self::dias($dias)." sob custódia.",
                "O item \"{$item->nome}\", cadastrado como perdido por {$autor->nome}, foi doado/descartado após ".self::dias($dias)." sob custódia.",
                route('itens.show', $item),
            );
        }

        return redirect()->route('itens.show', $item)->with('sucesso', "Item \"{$item->nome}\" doado/descartado após ".self::dias($dias)." sob custódia.");
    }

    /**
     * Devolvido é um estado final, definido manualmente: o servidor escolhe
     * o aluno que retirou o item, que passa a constar como dono.
     */
    public function devolver(Request $request, Item $item, ReivindicacaoService $reivindicacoes)
    {
        $request->validate(['aluno_id' => ['required', 'uuid']], [
            'aluno_id.required' => 'Selecione o aluno que retirou o item.',
        ]);

        $aluno = User::where('id', $request->input('aluno_id'))->where('tipo', TipoUsuario::ALUNO)->first();

        if (! $aluno) {
            return back()->withErrors(['aluno_id' => 'Aluno inválido.']);
        }

        $devolvido = DB::transaction(function () use ($item, $aluno, $reivindicacoes) {
            $item = Item::whereKey($item->id)->lockForUpdate()->firstOrFail();

            if ($item->status !== StatusItem::ENCONTRADO) {
                return false;
            }

            $item->update(['status' => StatusItem::DEVOLVIDO, 'dono_id' => $aluno->id]);
            $item->registrarHistorico('devolucao', "Item devolvido a {$aluno->nome}");
            $reivindicacoes->encerrarPendentes($item);

            return true;
        });

        if (! $devolvido) {
            return back()->withErrors(['item' => 'Só é possível devolver itens com status Encontrado.']);
        }

        Avisos::aluno(
            $aluno,
            'Item devolvido',
            "O item \"{$item->nome}\" foi registrado como devolvido a você.",
            "O item \"{$item->nome}\" foi registrado como devolvido a {$aluno->nome}.",
            route('itens.show', $item),
        );

        return back()->with('sucesso', "Item devolvido a {$aluno->nome}.");
    }

    /**
     * Endpoint AJAX consumido pelo formulário de cadastro (motor de
     * match e similaridade descrito no relatório técnico).
     */
    public function match(Request $request, ItemMatchService $service)
    {
        $texto = (string) $request->query('nome', '');
        $semelhantes = $service->buscarSemelhantes($texto);

        return response()->json([
            'total' => $semelhantes->count(),
            'itens' => $semelhantes,
        ]);
    }
}
