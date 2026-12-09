# Copilot Instructions — Direto na Planta

Portal imobiliário PHP (MVC customizado) rodando em XAMPP. Listagem de imóveis, empreendimentos, construtoras, blog, painel administrativo e dashboard do cliente.

## Idioma

- Sempre responder em **português (pt-BR)**.
- Comentários no código em português.

## Arquitetura

| Camada | Localização | Descrição |
|---|---|---|
| Roteamento | `index.php` → `app/config.php` | URL amigável parseada via `returnFriendyURL()`, busca na tabela `PAGINAS`, despacha para Controller |
| Controllers | `app/Controllers/` | Classes estáticas com `index($viewFile)`. Namespace `App\Controllers`. Sufixo `Controller` |
| Models | `app/Models/` | Herdam de `BaseModel` (query builder fluent sobre ezSQL/MySQLi) |
| Views | `views/` | PHP puro, recebem dados via `extract()` da função `view($view, $data)` |
| Helpers | `app/Helpers/` | Funções globais: `url_helpers`, `assets_helpers`, `template_helpers`, `html_helpers`, etc. |
| Services (AJAX) | `app/Http/services/` | Endpoints JSON com CSRF, validação de método HTTP, `respondJson()` |
| Admin | `q-admin/` | CMS separado com CRUD próprio |

### Fluxo de requisição

```
Request → index.php → sanitiza INPUT → parseia URL amigável ($__URL__)
→ busca rota em PAGINAS (banco) → require Controller → Controller::index($view)
→ view($viewFile, $data) → extract + include da view
```

## Convenções obrigatórias

### Assets (CSS/JS)

- **NUNCA editar** arquivos em `assets/` — são compilados automaticamente.
- Fontes SCSS ficam em `resources/css/` → compilados pelo Koala para `assets/css/`.
- Fontes JS ficam em `resources/js/` → compilados para `assets/js/`.
- `add_javascript(['arquivo'])` carrega de `assets/js/`, não de `resources/js/`.
- `add_style(['arquivo'])` carrega de `assets/css/`.
- Em localhost, versioning automático com `rand()` (cache bust).

### Banco de dados

- **Lib**: ezSQL (`app/Lib/ezsql/`) sobre MySQLi.
- **Prefixo**: `adm_` (constante `PREFIX`).
- Nomes de tabelas definidos como constantes em `app/config.php` (ex: `IMOVEIS`, `CLIENTES`, `BLOG`).
- Query builder fluent: `BaseModel::find(TABELA)->select([...])->where(...)->get()`.
- Escapamento: sempre usar `BaseModel::escape($value)` ou bindings do query builder.

#### Alterações no banco local

- Ao adicionar ou alterar campos, não basta atualizar o arquivo SQL: aplicar também a alteração no banco local do XAMPP antes de concluir a tarefa.
- Para acessar o banco pelo PHP CLI, executar o script via entrada padrão (`@' ... '@ | php`) a partir da raiz do repositório. Antes de carregar `app/config.php`, definir:

  ```php
  $_SERVER['DOCUMENT_ROOT'] = dirname(getcwd());
  $_SERVER['HTTP_HOST'] = 'localhost';
  require 'app/config.php';
  ```

- Usar a conexão `$db` e os nomes de tabela de `$tables`. Consultar `INFORMATION_SCHEMA.COLUMNS` para verificar se a coluna já existe; se estiver ausente, executar somente o `ALTER TABLE` necessário via `$db->query()` e consultar novamente o esquema para validar tipo, nulabilidade e valor padrão.
- Não usar `php -r` para scripts multilinha nem tentar executar todo `migration.sql` sem verificar seus efeitos. A execução pelo PHP via entrada padrão com as variáveis de servidor acima é o procedimento validado para este repositório.

### Controllers

- Namespace `App\Controllers\NomeController`.
- Método principal: `public static function index($viewFile)`.
- Chama `view($viewFile, $data)` para renderizar.

### Views

- Caminho base: `views/`.
- Sub-pastas: `dashboard/`, `includes/` (componentes), `sections/` (blocos reutilizáveis).
- Dados disponíveis: `$_SEO`, `$MOBILE`, `$TABLET`, `$_param`.
- Escape de saída HTML: `e($value)` (wrapper de `htmlspecialchars`).

### Services AJAX

- Constante global JS `SERVICES` aponta para `/app/Http/services/`.
- Padrão: validar método HTTP → validar CSRF → sanitizar input → processar → `respondJson($code, $payload)`.
- Sempre retornar `Content-Type: application/json`.

### Segurança

- Input sanitizado via `Sanitizer::inputSanitizer()` e `sanitizeInput()`.
- Proteção SQL via `antiSQL()` e `BaseModel::escape()`.
- CSRF tokens por sessão (`$_SESSION['csrf_cliente_*']`).
- Escape HTML: `e($value)`.
- Confirmações destrutivas no frontend: usar **SweetAlert** (nunca `confirm()` nativo).

### Componentes UI

- Imagens: `getImg($name, $alt)` renderiza `<picture>` com WebP/fallback + lazy loading.
- Botões: `renderBtn($options)` com ícones FontAwesome.
- Menu ativo: `renderMenuItem($item, $pg)` com classe `is-active`.

## Tabelas principais

| Constante | Domínio |
|---|---|
| `IMOVEIS`, `IMOVEIS_IMG`, `IMOVEIS_CARACTERISTICAS` | Imóveis |
| `EMPREENDIMENTOS`, `EMPREENDIMENTOS_IMG` | Empreendimentos |
| `CLIENTES`, `USUARIOS_PORTAL`, `USUARIOS_PORTAL_ROLES` | Autenticação do portal |
| `CONSTRUTORAS` | Construtoras |
| `BLOG`, `BLOG_IMG`, `BLOG_CATEGORIAS` | Blog |
| `PLANOS_ANUNCIOS`, `ASSINATURAS` | Comercial |
| `PAGINAS` | Roteamento / CMS |

## Ambiente

- **Local**: XAMPP, `LOCALHOST = true`, `SHIFT_NUM = 1`, auto-reload com `live.js`.
- **Produção**: `LOCALHOST = false`, `SHIFT_NUM = 2`.
- Timezone: `America/Sao_Paulo`.
- Locale: `pt_BR.UTF8`.

## Padrões para novas funcionalidades

1. **Nova página**: Criar registro em `PAGINAS` (banco) → criar Controller em `app/Controllers/` → criar view em `views/`.
2. **Novo endpoint AJAX**: Criar arquivo em `app/Http/services/` seguindo o padrão de CSRF + `respondJson()`.
3. **Novo model**: Herdar de `BaseModel` em `app/Models/`, definir `getTable()`.
4. **Novo CSS/JS**: Editar em `resources/css/` ou `resources/js/` — nunca em `assets/`.
