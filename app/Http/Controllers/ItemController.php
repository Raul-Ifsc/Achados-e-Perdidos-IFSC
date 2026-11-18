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

    private const LOCAIS_GUARDA = ['Secretaria', 'Sala dos Professores', 'Coordenação', 'Portaria', 'Biblioteca'];

    /** Dias em custódia a partir dos quais um item encontrado pode ser doado. */
    private const DIAS_PARA_DOACAO = 30;

    /**
     * Página "Buscar Item": listagem com filtros de descrição, status,
     * local e data, disponível para ambos os perfis (aluno e servidor).
     */
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', 'in:perdido,encontrado,devolvido,doado'],
            'data' => ['nullable', 'date'],
        ]);

        $filtros = $request->only(['descricao', 'status', 'local', 'data']);

        $itens = Item::query()
            ->with(['itemEncontrado', 'usuario', 'fotos'])
            ->filtro($filtros)
            ->orderByDesc('data_ocorrencia')
            ->paginate(10)
            ->withQueryString();

        $meusItens = auth()->user()
            ->itensCadastrados()
            ->with('fotos')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('itens.busca', [
            'itens' => $itens,
            'filtros' => $filtros,
            'locais' => self::LOCAIS,
            'meusItens' => $meusItens,
            'statusOpcoes' => StatusItem::cases(),
        ]);
    }

    /**
     * Página "Cadastrar Item". Alunos só cadastram itens PERDIDOS;
     * servidores podem registrar itens ENCONTRADOS (com custódia),
     * DEVOLVIDOS ou DOADOS diretamente.
     */
    public function create()
    {
        return view('itens.cadastro', [
            'item' => null,
            'locais' => self::LOCAIS,
            'locaisGuarda' => self::LOCAIS_GUARDA,
            'statusOpcoes' => [StatusItem::ENCONTRADO],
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
            ItemEncontrado::create([
                'item_id' => $item->id,
                'local_guarda' => $dados['local_guarda'],
                'responsavel_id' => $user->id,
            ]);
            $item->registrarHistorico(
                'status_encontrado',
                "Status definido como Encontrado - em custódia na {$dados['local_guarda']}"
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

        return view('itens.show', [
            'item' => $item,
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

        // Devolvido e Doado são definidos por ações próprias na tela do item.
        $statusOpcoes = $item->status === StatusItem::PERDIDO
            ? [StatusItem::PERDIDO, StatusItem::ENCONTRADO]
            : [$item->status];

        return view('itens.cadastro', [
            'item' => $item,
            'locais' => self::LOCAIS,
            'locaisGuarda' => self::LOCAIS_GUARDA,
            'statusOpcoes' => $statusOpcoes,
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
        $statusAnterior = $item->status;

        $item->update([
            'nome' => $dados['nome'],
            'descricao' => $dados['descricao'],
            'data_ocorrencia' => $dados['data_ocorrencia'],
            'local' => $dados['local'] ?? null,
            'status' => $dados['status'],
        ]);

        if ($dados['status'] === StatusItem::ENCONTRADO->value) {
            ItemEncontrado::updateOrCreate(
                ['item_id' => $item->id],
                ['local_guarda' => $dados['local_guarda'], 'responsavel_id' => $request->user()->id]
            );
        }

        if ($statusAnterior->value !== $dados['status']) {
            $item->registrarHistorico(
                'mudanca_status',
                "Status definido como Encontrado - em custódia na {$dados['local_guarda']}"
            );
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
     * Página "Itens Próximos da Doação": itens com status Encontrado,
     * ordenados pelos que estão em custódia há mais tempo primeiro —
     * ajuda o servidor a decidir o que já pode ser doado (regra de
     * negócio: 30 dias em custódia sem reivindicação aprovada).
     */
    public function proximosDoacao()
    {
        $itens = Item::query()
            ->with(['itemEncontrado.responsavel', 'fotos'])
            ->where('status', StatusItem::ENCONTRADO)
            ->orderBy('data_ocorrencia')
            ->get()
            ->map(function (Item $item) {
                $dias = (int) $item->data_ocorrencia->diffInDays(now());
                $item->dias_em_custodia = $dias;
                $item->dias_restantes_doacao = self::DIAS_PARA_DOACAO - $dias;
                return $item;
            });

        return view('itens.proximos-doacao', [
            'itens' => $itens,
            'diasParaDoacao' => self::DIAS_PARA_DOACAO,
        ]);
    }

    /** Doado é um estado final: encerra também as reivindicações ainda pendentes. */
    public function marcarDoado(Item $item, ReivindicacaoService $reivindicacoes)
    {
        $doado = DB::transaction(function () use ($item, $reivindicacoes) {
            $item = Item::whereKey($item->id)->lockForUpdate()->firstOrFail();

            if ($item->status !== StatusItem::ENCONTRADO) {
                return false;
            }

            $item->update(['status' => StatusItem::DOADO]);
            $item->registrarHistorico('mudanca_status', 'Item doado após '.self::DIAS_PARA_DOACAO.' dias sem reclamação');
            $reivindicacoes->encerrarPendentes($item);

            return true;
        });

        if (! $doado) {
            return back()->withErrors(['item' => 'Só é possível doar itens com status Encontrado.']);
        }

        return redirect()->route('itens.show', $item)->with('sucesso', "Item \"{$item->nome}\" marcado como doado.");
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
