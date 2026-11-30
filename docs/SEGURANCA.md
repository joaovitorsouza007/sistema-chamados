# Segurança

Documento das medidas de segurança implementadas, com referência ao código.
Atualizado a cada etapa do desenvolvimento.

## Matriz de requisitos (RS01–RS10)

| ID | Requisito | Status | Onde está implementado |
|----|-----------|--------|------------------------|
| RS01 | Proteção de senhas | ✅ Implementado | `password_hash()` no cadastro e seed; `password_verify()` no login |
| RS02 | Proteção de páginas privadas | ✅ Implementado | `require_login()` em `includes/auth.php`, chamado em `dashboard.php` e `admin.php` |
| RS03 | Controle de permissões | ✅ Implementado | `is_admin()` / `require_admin()` em `includes/auth.php` |
| RS04 | SQL Injection | ✅ Implementado | PDO com prepared statements em todas as consultas |
| RS05 | XSS | ✅ Implementado | `e()` (htmlspecialchars) em toda saída de dados |
| RS06 | IDOR | ✅ Implementado | `pode_acessar_chamado()` / `pode_editar_chamado()` em `includes/tickets.php`; verificações em `chamado.php` e `editar-chamado.php` |
| RS07 | CSRF | ✅ Implementado | `csrf_field()` / `require_csrf()` em todos os POST |
| RS08 | Segurança da sessão | ✅ Implementado | `session_regenerate_id(true)` no login; `session_destroy()` no logout; cookie HttpOnly + SameSite |
| RS09 | Validação de dados | ✅ Implementado | Validação server-side no cadastro (nome, e-mail, senha) |
| RS10 | Escalonamento de privilégios | ✅ Implementado | Cadastro grava `perfil = 'funcionario'` fixo, ignorando qualquer campo enviado |

## Detalhes por requisito

### RS01 — Proteção de senhas
- Cadastro e seed usam `password_hash($senha, PASSWORD_DEFAULT)` (bcrypt).
- Login usa `password_verify()`, nunca comparação direta.
- Nenhuma senha em texto puro é persistida ou versionada.

### RS02 — Páginas privadas
- `require_login()` verifica a sessão no back-end e redireciona para o login.
- A verificação ocorre **antes** de qualquer renderização de conteúdo privado.

### RS03 — Controle de permissões
- `require_admin()` bloqueia com HTTP 403 qualquer acesso de funcionário a rotas administrativas.
- A decisão é tomada no servidor; ocultar links é apenas cosmético.

### RS04 — SQL Injection
- Todas as consultas usam `PDO::prepare()` com parâmetros nomeados.
- `PDO::ATTR_EMULATE_PREPARES => false` garante prepared statements reais no MySQL.

### RS05 — XSS
- Toda saída dinâmica passa por `e()`, que aplica `htmlspecialchars()` com `ENT_QUOTES`.
- Inclui nome do usuário, mensagens e valores reexibidos em formulários.

### RS06 — IDOR
- `pode_acessar_chamado()`: admin acessa qualquer chamado; funcionário apenas os próprios.
- `pode_editar_chamado()`: funcionário só edita/exclui o próprio chamado **pendente**.
- As verificações ocorrem no back-end, antes de renderizar ou alterar qualquer registro.
- O `UPDATE`/`DELETE` de edição repete a condição `user_id = :uid AND status = :status`
  no próprio SQL (defesa em profundidade), mesmo após a checagem em PHP.
- Acesso indevido retorna HTTP 403.

### RS07 — CSRF
- Token de 32 bytes gerado por `random_bytes()` e guardado na sessão.
- `require_csrf()` valida com `hash_equals()` (comparação em tempo constante) em todo POST.
- O logout também exige POST + CSRF.

### RS08 — Sessão
- `session_regenerate_id(true)` após login (previne fixação de sessão).
- `session_destroy()` + limpeza do cookie no logout.
- Cookie com `HttpOnly`, `SameSite=Lax` e `Secure` automático sob HTTPS.

### RS09 — Validação
- Nome: 3 a 100 caracteres.
- E-mail: formato válido e até 150 caracteres.
- Senha: mínimo de 8 caracteres e confirmação idêntica.
- A validação de front-end é apenas conveniência; o servidor sempre revalida.

### RS10 — Escalonamento de privilégios
- O formulário de cadastro público **não** possui campo de perfil.
- Mesmo que um atacante envie `perfil=administrador` na requisição, o back-end ignora e grava `funcionario`.
- O administrador só existe via `scripts/seed.php`.

## Testes de segurança já executados

Ver `docs/TESTES.md` para os resultados detalhados.
