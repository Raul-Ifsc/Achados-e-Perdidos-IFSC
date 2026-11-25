# Sistema de Achados e Perdidos - IFSC Câmpus Tubarão

Aplicação web completa em **Laravel 11 + PostgreSQL** para o gerenciamento de
objetos perdidos e encontrados no IFSC Câmpus Tubarão, desenvolvida como
Trabalho de Conclusão de Curso.

## Stack

- PHP 8.2+ / Laravel 11
- PostgreSQL 14 ou superior (testado na 16)
- Blade (views), sem build de front-end (CSS puro, portado do protótipo aprovado)
- Autenticação local (dev) com ponto de integração pronto para LDAP institucional (produção)

## Como rodar localmente

Pré-requisitos: PHP >= 8.4.1 (exigido pelas dependências travadas no
`composer.lock`), Composer, PostgreSQL e as extensões `pdo_pgsql`, `pgsql`,
`mbstring`, `openssl`, `fileinfo`, `curl`, `tokenizer`, `xml`, `ctype`, `json`.
No Windows, `pdo_pgsql` e `pgsql` precisam estar ligadas no `php.ini`
(tire o `;` de `extension=pdo_pgsql` e `extension=pgsql`).

```bash
# 1. Instalar as dependências (baixa o framework Laravel e libs via Composer/Packagist)
composer install

# 2. Configurar o ambiente
cp .env.example .env
php artisan key:generate

# 3. Criar o banco de dados PostgreSQL (ajuste usuário/senha no .env se necessário)
psql -U postgres -c "CREATE DATABASE achados_perdidos ENCODING 'UTF8';"
# (ou crie pelo pgAdmin: botão direito em Databases > Create > Database)

# 4. Rodar as migrations e popular com dados de demonstração
php artisan migrate --seed

# 5. Link de storage público (para as fotos dos itens)
php artisan storage:link

# 6. Subir o servidor de desenvolvimento
php artisan serve
```

Acesse **http://localhost:8000**.

### Contas de acesso

Só existe **uma conta fixa** no seeder - um Servidor de exemplo, porque
esta fase de testes não tem acesso a um e-mail institucional de servidor
de verdade para se autocadastrar:

| Perfil    | E-mail                | Senha     |
|-----------|------------------------|-----------|
| Servidor administrador | servidor@ifsc.edu.br  | senha123  |

**Alunos criam a própria conta** pela tela "Criar Conta" (link na tela de
login), usando um e-mail institucional real (`usuario@aluno.ifsc.edu.br`)
— o domínio é fixo pela própria estrutura do formulário (você só digita a
parte antes do "@"), então não é possível cadastrar outro domínio por ali.

**Responsáveis** são cadastrados só pelo Servidor administrador, pelo botão
"Cadastrar Responsável" dentro da tela **Usuários** (não existe cadastro
público de responsável). Os alunos vinculados são escolhidos num pop-up
de pesquisa. O vínculo é com um ou mais Alunos já
existentes (é muitos-para-muitos: um responsável pode responder por
vários alunos, e um aluno pode ter mais de um responsável - ex.: pai e
mãe cadastrados separadamente). O responsável não define senha nessa
tela - ele recebe um e-mail para criar a própria senha (mesmo fluxo de
"esqueci minha senha"), já que normalmente não tem e-mail institucional.

### Recuperação de senha

A tela de login tem um link "Esqueceu a senha?" - funciona para os três
perfis (Aluno/Servidor digitam o usuário; Responsável digita o e-mail
completo) e envia um link de redefinição por e-mail de verdade (usa a
mesma configuração de e-mail do `.env`).

### Telas de consulta

- **Usuários** (menu, exclusivo do Servidor administrador): lista todos os usuários do
  sistema, com filtro por perfil. Mostra matrícula/SIAPE/setor conforme o
  tipo, os vínculos de Responsável↔Aluno, e sinaliza quem ainda não
  definiu a senha. Tem o botão **Promover a administrador** nas linhas de servidores comuns.
- **Estatísticas** (menu, servidores): cartões com a situação atual (perdidos, encontrados, devolvidos,
  doados/descartados), gráfico e tabela de movimentação por mês (6, 12 ou 24 meses), taxa de
  devolução, tempo médio até a devolução, itens com prazo de doação vencido, reivindicações por
  situação e locais com mais ocorrências. Calculado em `EstatisticasController` a partir das datas
  de cada evento; o gráfico é feito só com HTML/CSS (sem biblioteca).
- **Meus Alunos** (menu, exclusivo do Responsável): lista os alunos
  vinculados à própria conta, com a contagem de itens cadastrados e
  reivindicações de cada um.
- **Próximos da Doação** (menu, exclusivo do Servidor): itens com status
  Encontrado, ordenados pelos que estão em custódia há mais tempo. Mostra
  quantos dias faltam para completar o prazo de doação do item, definido no cadastro (padrão de 6 meses; ou um aviso "Pode doar" se
  já passou), com um botão de ação rápida para marcar como Doado/Descartado sem
  precisar abrir o formulário completo de edição.

### Pop-ups e navegação

- **Pop-ups (janelas modais)** são usados para tudo que é seleção ou
  consulta pontual, em vez de abrir outra página:
  - *Cadastrar Responsável* e *Definir dono*: abrem uma janela de
    **pesquisa de alunos** (por nome, e-mail ou matrícula, com paginação).
    É a própria lista da tela "Usuários" reaproveitada
    (`usuarios/_lista.blade.php`, chamada com `?parcial=1`).
  - Página do item: **Histórico de movimentação**, **Reivindicações**
    (Servidor) e **"É meu"** (Aluno) abrem em pop-up.
  - Fecham pelo ×, pelo botão Cancelar/Fechar, clicando fora ou com Esc.
  - O código está em `public/js/app.js` (sem bibliotecas externas).
- **Navegação**: toda tela interna tem uma **seta de voltar** e uma
  **trilha** ("Início / Usuários / Cadastrar Responsável"). Na página de
  detalhes, a seta volta para a lista de onde a pessoa veio (busca com os
  filtros ou "Próximos da Doação"). O logo leva ao início do sistema.
- O histórico de movimentação fica **em cada item** (não existe uma tela
  de histórico geral).

### Banco de dados: PostgreSQL

- A busca de itens e de usuários **ignora maiúsculas e acentos** ("termica"
  acha "Térmica"). No PostgreSQL isso usa `ILIKE` + a extensão `unaccent`,
  criada pela primeira migration (`enable_unaccent_extension`). Se o usuário do
  banco não tiver permissão para criar extensões, o sistema continua
  funcionando, só que a busca passa a diferenciar acentos.
- E-mails são gravados e consultados **em minúsculas**.
- Os identificadores são UUID; formulários só aceitam UUID válido nesses campos.

### Usando o Supabase (PostgreSQL na nuvem)

O Supabase hospeda um PostgreSQL comum, então o projeto funciona nele sem
mudar de driver. **Só o banco vai para a nuvem** - o sistema (PHP) continua
rodando onde você o executar, e as **fotos dos itens continuam no disco**
(`storage/app/public`), não no Supabase.

1. Crie uma conta em supabase.com e um **New project**. Escolha a região mais
   próxima (ex.: São Paulo) e defina a **senha do banco** (evite caracteres
   especiais, para não precisar escapar nada).
2. No painel, clique em **Connect** e use o **Session pooler**: ele aceita
   IPv4 (a conexão "direta" do Supabase costuma ser só IPv6, e muitas redes
   domésticas e de laboratório não têm IPv6). Copie host, porta, usuário
   (`postgres.<ref-do-projeto>`) e nome do banco (`postgres`).
3. No `.env`, preencha `DB_HOST`, `DB_PORT=5432`, `DB_DATABASE=postgres`,
   `DB_USERNAME`, `DB_PASSWORD` e `DB_SSLMODE=require` (modelo no `.env.example`).
4. Rode `php artisan config:clear` e `php artisan migrate:fresh --seed`.
   **Atenção:** `migrate:fresh` apaga todas as tabelas do banco apontado.

**Segurança.** O Supabase cria uma API REST automática para as tabelas do
schema `public`, acessível com uma chave "anon" que não é secreta. Por isso a
migration `enable_rls_on_supabase` liga o RLS (Row Level Security) em todas as
tabelas, sem policies, o que bloqueia essa API; o Laravel não é afetado porque
conecta como dono das tabelas. Como reforço, dá para desligar a Data API em
*Project Settings* (o nome do menu pode variar), já que o sistema só usa a
conexão direta com o Postgres. Se você criar tabelas novas depois, ligue o RLS
nelas também (`ALTER TABLE nome ENABLE ROW LEVEL SECURITY;`).

**Prefira a porta 5432 (Session pooler).** A porta 6543 (Transaction pooler)
é pensada para funções serverless e conexões muito curtas; para o Laravel e
para as migrations, o Session pooler é a escolha segura.

## Estrutura do sistema

```
app/
  Enums/            TipoUsuario (aluno/servidor/responsavel), StatusItem,
                    StatusReivindicacao
  Models/           User (usuarios), Item, ItemEncontrado, FotoItem,
                    HistoricoItem, Reivindicacao, Notificacao
  Services/         ItemMatchService (motor de similaridade)
                    LdapAuthService (ponto de integração com o LDAP do IFSC)
  Http/Controllers/ ItemController, ReivindicacaoController, ResponsavelController,
                    PainelResponsavelController, UsuarioController,
                    FotoController,
                    Auth/AuthenticatedSessionController, Auth/RegisteredUserController,
                    Auth/PasswordResetLinkController, Auth/NewPasswordController
  Http/Middleware/  EnsureUserIsServidor (qualquer servidor), EnsureUserIsAdministrador
                    EnsureUserIsResponsavel (restringe ao perfil Responsável)
  Mail/             E-mails de notificação (reivindicação recebida/decidida, etc.)
  Notifications/    RedefinirSenhaNotification (e-mail de redefinição de senha, em português)
database/
  migrations/       Uma tabela por entidade do DER do relatório técnico
  seeders/          Cria só a conta de Servidor de exemplo
resources/views/    Blade - layout institucional replicado do protótipo aprovado
routes/web.php      Todas as rotas da aplicação
public/css/app.css  CSS portado do protótipo visual (tema verde/vermelho do IFSC)
```

## Modelagem de dados

Segue fielmente o Diagrama Entidade-Relacionamento do relatório técnico:
`usuarios` (aluno/servidor, com `matricula` ou `siape`/`setor`), `itens`
(status: perdido, encontrado, devolvido, doado), `item_encontrados`
(custódia física - 1:1 com item quando encontrado), `foto_itens`,
`historico_itens` (log de auditoria), `reivindicacoes` ("É meu",
fluxo antifraude) e `notifications` (avisos do sistema). Todas as chaves primárias usam
UUID, como especificado no relatório.

## Regras de negócio implementadas

- **Cadastro (servidor)**: escolhe entre "Perdi um item" (perdido) e "Encontrei um item" (encontrado, com prazo em meses para doação/descarte). Itens perdidos têm o botão **Item encontrado** na tela do item, que pede o prazo.
- **Celular**: o site é responsivo e o cadastro tem o botão "Tirar foto", que abre direto a câmera.
- **Aluno**: busca/filtra itens, vê detalhes, cadastra item **perdido** e registra
  reivindicação ("É meu") com justificativa. Cada aluno pode ter só uma
  reivindicação pendente por item; quem teve a reivindicação recusada pode tentar de novo.
<<<<<<< HEAD
- **Servidor**: faz o mesmo que o aluno e ainda cadastra itens **encontrados**, edita
=======
- **Servidor** (comum): só gerencia itens. Faz o mesmo que o aluno e ainda cadastra itens **encontrados**, edita
>>>>>>> 6b6c3f0 (Outras alterações pedidas na orientação.)
  registros, aprova ou recusa reivindicações, marca o item como **doado/descartado** e como
  **devolvido** (escolhendo o aluno que o retirou).
- **Servidor administrador**: tudo o que o servidor faz e mais: vê todos os usuários, cadastra e
  gerencia responsáveis e promove servidores a administradores. É um servidor com a coluna
  `usuarios.administrador` = true. Para criar o primeiro administrador ou tirar o acesso de
  alguém: `php artisan servidor:administrador email@ifsc.edu.br [--remover]`. Os servidores
  que já existiam na migration viram administradores, para ninguém perder acesso.
- **Status**: perdido -> encontrado -> devolvido ou doado. Devolvido e Doado são finais:
  o item não pode mais ser alterado. Ao aprovar uma reivindicação, as demais pendentes
  são recusadas; ao devolver ou doar, as pendentes são encerradas.
- **Validações**: matrícula com 12 dígitos e única; data da ocorrência não pode estar no
  futuro; no máximo 5 fotos por item.
- **Motor de match**: ao digitar o nome do item no cadastro, `GET /itens/match` alerta
  sobre itens semelhantes já cadastrados. Usa full text search do PostgreSQL (coluna
  `itens.busca` + índice GIN, configuração `pt_unaccent`): ignora acentos, reconhece plural e
  palavras parecidas, funciona com o nome ainda sendo digitado e ordena pelos mais parecidos.
- **Histórico**: cada mudança gera um registro em `historico_itens`, exibido no pop-up da
  página de detalhes. Para aluno e responsável, os nomes de outras pessoas são omitidos.
- **Notificações**: sino no cabeçalho com contador, usando o sistema de notificações do
  Laravel (tabela `notifications`) e também por e-mail. O responsável recebe os avisos dos
  alunos vinculados. Falha no envio de e-mail não desfaz a ação. Em desenvolvimento, use
  `MAIL_MAILER=log` para ler os e-mails em `storage/logs/laravel.log`.
- **Responsáveis**: cadastrados pelo servidor administrador, que também pode vincular alunos a um
  responsável existente na tela **Usuários** ("Vincular aluno").

## Integração institucional (produção)

O sistema foi projetado, como no relatório técnico, para ser implantado
na infraestrutura do IFSC com:

- **Autenticação via LDAP institucional** - ver `App\Services\LdapAuthService`
  e `config/ldap.php`. Hoje (`LDAP_ENABLED=false`), o login usa e-mail/senha
  local (tabela `usuarios`) para desenvolvimento e testes/homologação.
  Para produção, habilite `LDAP_ENABLED=true`, configure o host/base DN em
  `config/ldap.php` e implemente o bind real (instruções e exemplo de
  código já documentados no próprio serviço).
- **SSO via Moodle IFSC** - parâmetros já reservados em `config/ldap.php`
  (`moodle_sso`), a serem implementados junto da integração LDAP.
- **Servidor de e-mail institucional** - basta apontar `MAIL_HOST`,
  `MAIL_USERNAME` e `MAIL_PASSWORD` no `.env` de produção.

## Comandos úteis

```bash
php artisan migrate:fresh --seed   # recria o banco do zero com dados de exemplo
php artisan route:list             # lista todas as rotas
php artisan tinker                 # console interativo para testar models
```
