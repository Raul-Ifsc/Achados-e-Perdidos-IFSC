<?php

namespace Database\Seeders;

use App\Enums\StatusItem;
use App\Enums\StatusReivindicacao;
use App\Enums\TipoUsuario;
use App\Models\Item;
use App\Models\ItemEncontrado;
use App\Models\Reivindicacao;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder limpo para validação do TCC.
 * 1 admin, 1 servidor comum, 1 aluno, 1 responsável (vinculado ao aluno).
 * 1 item para cada status com locais/datas variados.
 * Senha única para todos: "senha123"
 */
class TesteValidacaoSeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->info('Criando dados limpos para validação do TCC...');

        // Senha única
        $senha = Hash::make('senha123');

        // 1. ADMINISTRADOR
        $admin = User::firstOrCreate(
            ['email' => 'admin@ifsc.edu.br'],
            [
                'nome' => 'Administrador do Sistema',
                'password' => $senha,
                'tipo' => TipoUsuario::SERVIDOR,
                'siape' => '0000001',
                'setor' => 'TI / Administração',
                'administrador' => true,
                'email_verified_at' => now(),
            ]
        );
        $this->command?->info('  👑 1 administrador criado');

        // 2. SERVIDOR COMUM (genérico) - o DatabaseSeeder já cria servidor@ifsc.edu.br como admin
        // Atualizamos para ser servidor comum e criamos o admin separado
        $servidor = User::firstOrCreate(
            ['email' => 'servidor@ifsc.edu.br'],
            [
                'nome' => 'Servidor Comum',
                'password' => $senha,
                'tipo' => TipoUsuario::SERVIDOR,
                'siape' => '1234567',
                'setor' => 'Assistência de Alunos',
                'administrador' => false,
                'email_verified_at' => now(),
            ]
        );
        // Garante que é servidor comum (não admin)
        $servidor->update(['administrador' => false, 'nome' => 'Servidor Comum', 'siape' => '1234567', 'setor' => 'Assistência de Alunos']);
        $this->command?->info('  👩‍💼 1 servidor comum criado');

        // 3. ALUNO (genérico)
        $aluno = User::firstOrCreate(
            ['email' => 'aluno@aluno.ifsc.edu.br'],
            [
                'nome' => 'Estudante Teste',
                'password' => $senha,
                'tipo' => TipoUsuario::ALUNO,
                'matricula' => '202410000001',
                'email_verified_at' => now(),
            ]
        );
        $this->command?->info('  👨‍🎓 1 aluno genérico criado');

        // 4. RESPONSÁVEL (genérico) + vínculo
        $responsavel = User::firstOrCreate(
            ['email' => 'responsavel@email.com'],
            [
                'nome' => 'Responsável Teste',
                'password' => $senha,
                'tipo' => TipoUsuario::RESPONSAVEL,
                'email_verified_at' => now(),
            ]
        );
        $aluno->responsaveisVinculados()->syncWithoutDetaching([$responsavel->id]);
        $this->command?->info('  👨‍👦 1 responsável genérico criado e vinculado ao aluno');

        // 5. ITENS - um para cada status
        $locais = [
            'Sala de Aula',
            'Laboratório de Informática',
            'Biblioteca',
            'Refeitório',
            'Corredor',
            'Área Externa',
            'Coordenação',
            'Portaria',
        ];

        // --- PERDIDO (cadastrado pelo aluno) ---
        $itemPerdido = Item::firstOrCreate(
            ['nome' => 'Notebook Dell Inspiron 15 preto', 'status' => StatusItem::PERDIDO, 'usuario_id' => $aluno->id],
            [
                'descricao' => 'Notebook Dell Inspiron 15, cor preta, adesivo do IFSC na tampa. Perdi durante a aula de Programação Web.',
                'data_ocorrencia' => Carbon::now()->subDays(2)->setTime(14, 30),
                'local' => 'Sala de Aula',
                'dono_id' => null,
            ]
        );
        if ($itemPerdido->wasRecentlyCreated) {
            $itemPerdido->registrarHistorico('cadastro', "Item cadastrado por {$aluno->nome} (aluno)");
        }

        // --- ENCONTRADO (cadastrado pelo servidor comum) ---
        // IMPORTANTE: em itens cadastrados JÁ como encontrado:
        // - data_ocorrencia = encontrado_em = data/hora do ACHADO
        // - local = local onde foi ACHADO (Corredor)
        // - local_guarda = onde fica guardado (Coordenadoria Pedagógica)
        // - responsavel = quem cadastrou (Servidor Comum)
        $dataAchado = Carbon::now()->subDays(5)->setTime(11, 0);
        $itemEncontrado = Item::firstOrCreate(
            ['nome' => 'Celular Samsung Galaxy A54 azul', 'status' => StatusItem::ENCONTRADO, 'usuario_id' => $servidor->id],
            [
                'descricao' => 'Celular Samsung Galaxy A54 azul, capa transparente com risquinhos. Encontrado no corredor e entregue na Coordenadoria Pedagógica.',
                'data_ocorrencia' => $dataAchado,        // = data do achado
                'local' => 'Corredor',                    // local onde foi ACHADO (perda)
                'dono_id' => null,
            ]
        );
        if ($itemEncontrado->wasRecentlyCreated) {
            $itemEncontrado->registrarHistorico('cadastro', "Item cadastrado por {$servidor->nome} (servidor)");

            ItemEncontrado::firstOrCreate(
                ['item_id' => $itemEncontrado->id],
                [
                    'local_guarda' => 'Coordenadoria Pedagógica',
                    'responsavel_id' => $servidor->id,
                    'meses_para_doacao' => 6,
                    'encontrado_em' => $dataAchado,
                ]
            );
            $itemEncontrado->registrarHistorico(
                'status_encontrado',
                'Item encontrado - em custódia na Coordenadoria Pedagógica (prazo para doação/descarte: 6 meses)'
            );
        }

        // --- DEVOLVIDO (cadastrado pelo aluno, devolvido pelo servidor) ---
        $itemDevolvido = Item::firstOrCreate(
            ['nome' => 'Mochila Nike preta com chaveiro', 'status' => StatusItem::DEVOLVIDO, 'usuario_id' => $aluno->id],
            [
                'descricao' => 'Mochila Nike preta, chaveiro de pompom rosa no zíper principal. Esqueci na biblioteca.',
                'data_ocorrencia' => Carbon::now()->subDays(10)->setTime(16, 45),
                'local' => 'Biblioteca',
                'dono_id' => $aluno->id,
            ]
        );
        if ($itemDevolvido->wasRecentlyCreated) {
            $itemDevolvido->registrarHistorico('cadastro', "Item cadastrado por {$aluno->nome} (aluno)");
            $itemDevolvido->registrarHistorico('devolucao', "Item devolvido a {$aluno->nome}");
        }

        // --- DOADO (cadastrado pelo servidor, prazo expirado) ---
        $itemDoado = Item::firstOrCreate(
            ['nome' => 'Guarda-chuva preto compacto', 'status' => StatusItem::DOADO, 'usuario_id' => $servidor->id],
            [
                'descricao' => 'Guarda-chuva preto compacto, sem identificação. Doado após prazo de custódia expirado sem reivindicação.',
                'data_ocorrencia' => Carbon::now()->subDays(70)->setTime(9, 0),
                'local' => 'Área Externa',
                'dono_id' => null,
            ]
        );
        if ($itemDoado->wasRecentlyCreated) {
            $itemDoado->registrarHistorico('cadastro', "Item cadastrado por {$servidor->nome} (servidor)");
            $itemDoado->registrarHistorico('mudanca_status', 'Item doado/descartado após 30 dias sob custódia');
        }

        $this->command?->info('  📦 4 itens criados (1 por status)');

        // Resumo final
        $this->command?->info('');
        $this->command?->info('═══════════════════════════════════════');
        $this->command?->info('  RESUMO - DADOS LIMPOS PARA VALIDAÇÃO TCC');
        $this->command?->info('═══════════════════════════════════════');
        $this->command?->info('');
        $this->command?->info('🔐 CREDENCIAIS (senha para TODOS: senha123)');
        $this->command?->info('');
        $this->command?->info('  ADMIN:           admin@ifsc.edu.br');
        $this->command?->info('  SERVIDOR COMUM:  servidor@ifsc.edu.br');
        $this->command?->info('  ALUNO:           aluno@aluno.ifsc.edu.br  (matrícula: 202410000001)');
        $this->command?->info('  RESPONSÁVEL:     responsavel@email.com  → vinculado ao aluno acima');
        $this->command?->info('');
        $this->command?->info('📦 ITENS:');
        $this->command?->info('  🔴 PERDIDO    - Notebook Dell Inspiron 15 preto        | Sala de Aula       | 2 dias atrás  | Aluno');
        $this->command?->info('  🟢 ENCONTRADO - Celular Samsung Galaxy A54 azul         | Corredor           | 5 dias atrás  | Servidor (custódia 6 meses)');
        $this->command?->info('  ✅ DEVOLVIDO  - Mochila Nike preta com chaveiro         | Biblioteca         | 10 dias atrás | Aluno (já devolvido)');
        $this->command?->info('  📦 DOADO      - Guarda-chuva preto compacto             | Área Externa       | 70 dias atrás | Servidor (doado)');
        $this->command?->info('');
        $this->command?->info('═══════════════════════════════════════');
    }
}