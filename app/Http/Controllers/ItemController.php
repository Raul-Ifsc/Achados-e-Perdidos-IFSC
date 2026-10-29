<?php

namespace App\Http\Controllers;

use App\Enums\StatusItem;
use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Models\Item;
use App\Models\ItemEncontrado;
use App\Services\ItemMatchService;
use Illuminate\Http\Request;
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
                $caminho = $foto->store('itens', 'public');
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
                "Status definido como Encontrado — em custódia na {$dados['local_guarda']}"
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
        $item->load(['itemEncontrado', 'fotos']);

        return view('itens.cadastro', [
            'item' => $item,
            'locais' => self::LOCAIS,
            'locaisGuarda' => self::LOCAIS_GUARDA,
        ]);
    }

    public function update(UpdateItemRequest $request, Item $item)
    {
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
            $descricoes = [
                'encontrado' => "Status definido como Encontrado — em custódia na {$dados['local_guarda']}",
                'devolvido' => 'Item devolvido ao proprietário',
                'doado' => 'Item doado após 30 dias sem reclamação',
                'perdido' => 'Status alterado para Perdido',
            ];
            $item->registrarHistorico('mudanca_status', $descricoes[$dados['status']] ?? 'Status atualizado');
        }

        // Remove as fotos marcadas para exclusão
        $totalRemovidas = 0;
        if ($request->filled('remover_fotos')) {
            $fotosParaRemover = $item->fotos()->whereIn('id', $request->input('remover_fotos'))->get();
            foreach ($fotosParaRemover as $foto) {
                Storage::disk('public')->delete($foto->caminho);
                $foto->delete();
                $totalRemovidas++;
            }
        }

        // Adiciona novas fotos enviadas
        $totalAdicionadas = 0;
        if ($request->hasFile('fotos')) {
            foreach ($request->file('fotos') as $foto) {
                $caminho = $foto->store('itens', 'public');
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

    /**
     * Ação rápida da tela "Itens Próximos da Doação": marca o item como
     * Doado sem precisar abrir o formulário completo de edição.
     */
    public function marcarDoado(Item $item)
    {
        if ($item->status !== StatusItem::ENCONTRADO) {
            return back()->withErrors(['item' => 'Só é possível doar itens com status Encontrado.']);
        }

        $item->update(['status' => StatusItem::DOADO]);
        $item->registrarHistorico('mudanca_status', 'Item doado após '.self::DIAS_PARA_DOACAO.' dias sem reclamação');

        return redirect()->route('itens.proximos-doacao')->with('sucesso', "Item \"{$item->nome}\" marcado como doado.");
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
