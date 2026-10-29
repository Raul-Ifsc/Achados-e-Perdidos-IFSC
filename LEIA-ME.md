# Etapa 4 — Busca e cadastro de itens

Objetivo: as duas telas centrais do sistema — buscar itens (com filtros)
e cadastrar um novo item, com regras diferentes para Aluno e Servidor.

## Novidades desta etapa

- `app/Http/Controllers/ItemController.php` — index, create, store, edit,
  update e o endpoint de match
- `app/Http/Requests/` — validação do formulário (regras mudam conforme
  o perfil logado)
- `app/Services/ItemMatchService.php` — motor de similaridade (alerta de
  itens parecidos ao digitar o nome no cadastro)
- `resources/views/layouts/app.blade.php` — layout com cabeçalho e menu
- `resources/views/itens/busca.blade.php` e `cadastro.blade.php`
- `public/css/app.css` (já veio na Etapa 3, usado agora pelas telas)

> Nesta etapa o botão **Detalhes** e o **"É meu"** ainda não aparecem —
> eles dependem da página de detalhes e do fluxo de reivindicação, que
> chegam completos na Etapa 5.

## Como testar

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Acesse **http://localhost:8000**, faça login e teste:

1. **Como Servidor** (carlos.souza@ifsc.edu.br / senha123): cadastre um
   item com status "Encontrado" e local de guarda; depois edite um item
   existente.
2. **Como Aluno** (raul.nandi@aluno.ifsc.edu.br / senha123): cadastre um
   item — o status "Perdido" é aplicado automaticamente, sem os campos
   de custódia.
3. Use os filtros da barra lateral (status, local, data, texto).
4. No formulário de cadastro, digite um nome parecido com algo que já
   existe (ex.: "Celular") e veja o alerta do motor de match aparecer.

## O que NÃO existe ainda (vem depois)

- Página de detalhes do item, histórico/timeline
- Reivindicação ("É meu"), aprovação/recusa e e-mails (Etapa 5)

## Atualização — correções de feedback

- **Categoria**: agora é um campo obrigatório no formulário de cadastro
  (Eletrônico, Documento, Material Escolar, Chave, Outro) — não vem mais
  fixo como "Outro".
- **Upload de fotos**: ao selecionar as imagens, agora aparecem miniaturas
  de confirmação abaixo da área de upload, antes mesmo de salvar. A
  mensagem de sucesso também informa quantas fotos foram anexadas.
- **Campo "Observações Adicionais" removido** do formulário (era
  redundante com a Descrição).
- **Busca/motor de match mais preciso**: agora só considera o termo
  digitado como início de uma palavra (ex.: buscar "ter" encontra
  "Térmica", mas não mais "aparente" só porque contém "te" no meio).
- **Botão Excluir**: adicionado na listagem de busca, exclusivo do
  perfil Servidor, com confirmação antes de excluir (remove também as
  fotos associadas).

## Atualização 2 — categoria no banco, fotos visíveis, busca por título, sem excluir

- **Removido o botão "Excluir"** que havia sido adicionado por engano na
  atualização anterior — não fazia parte do escopo pedido.
- **Categoria agora é uma tabela própria no banco** (`categorias`), não
  mais uma lista fixa no código. O item guarda `categoria_id`
  (chave estrangeira). Servidores podem cadastrar novas categorias
  direto pela tela de Cadastrar Item (bloco "Categorias" no topo,
  com "+ Cadastrar nova categoria").
- **Fotos agora aparecem de verdade**: miniatura na listagem de busca e
  na lista "Seus Registros" (a página de detalhes com carrossel completo
  chega na Etapa 5).
- **Busca corrigida**: agora prioriza o **nome/título** do item. Só usa a
  descrição como critério se nenhum item tiver o termo no nome — evitando
  que uma busca por "ca" traga itens só porque a palavra aparece em algum
  lugar no meio da descrição.

> **Atenção**: como a estrutura da tabela de itens mudou (categoria virou
> uma referência a outra tabela), é necessário rodar `php artisan
> migrate:fresh --seed` (em vez de só `migrate --seed`) para recriar o
> banco do zero com o novo formato.

## Atualização 3 — correção de escopo e gerenciamento de fotos

- **Removida a funcionalidade de "adicionar categoria pela tela"** — não
  fazia parte do pedido. A tabela `categorias` no banco continua existindo
  (é só uma tabela normal); se precisar de uma categoria nova, adicione
  diretamente no banco de dados (INSERT manual ou pelo phpMyAdmin/
  MySQL Workbench).
- **Gerenciamento de fotos na edição**: agora, ao editar um item, você vê
  as fotos já cadastradas (com uma caixinha de seleção em cada uma para
  marcar como "remover") e também pode adicionar novas fotos — tudo salvo
  de uma vez ao clicar em "Salvar Alterações".

## Atualização 4 — sem emojis, e fotos sem depender de link simbólico

- **Emojis removidos por completo**: não ficam mais salvos no banco (a
  coluna `icone` foi removida da tabela `categorias`) nem aparecem em
  nenhuma tela — nem no seletor de categoria, nem na listagem, nem nos
  detalhes. Onde não há foto, agora aparece um ícone neutro e genérico
  (fixo na tela, não vem do banco).
- **Fotos corrigidas de vez**: no Windows, `php artisan storage:link`
  cria um link simbólico que costuma exigir permissão de administrador
  — sem ela, as imagens dão erro 404 silenciosamente. Troquei por uma
  rota própria (`FotoController`) que lê o arquivo direto do disco e
  serve pelo Laravel, sem depender de link simbólico nenhum. Não
  precisa mais rodar `storage:link`.

> **Atenção**: como a tabela `categorias` mudou de novo (perdeu a coluna
> `icone`), rode `php artisan migrate:fresh --seed` mais uma vez.
