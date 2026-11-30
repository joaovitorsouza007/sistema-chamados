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
| RS08 | Segurança da sessão | ✅ Implementado | `session_regenerate_id(true)` no login; `session_destroy()` no logout; cookie HttpOnly + SameSite; timeout por inatividade |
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
- `enforce_session_timeout()` encerra a sessão após **30 minutos** de inatividade
  e redireciona para `login.php?expirou=1`.

### RS09 — Validação
- Nome: 3 a 100 caracteres.
- E-mail: formato válido e até 150 caracteres.
- Senha: mínimo de 8 caracteres e confirmação idêntica.
- A validação de front-end é apenas conveniência; o servidor sempre revalida.

### RS10 — Escalonamento de privilégios
- O formulário de cadastro público **não** possui campo de perfil.
- Mesmo que um atacante envie `perfil=administrador` na requisição, o back-end ignora e grava `funcionario`.
- O administrador só existe via `scripts/seed.php`.

## Desafios adicionais implementados

### Bloqueio temporário por tentativas de login
- **Regra:** 5 tentativas inválidas consecutivas bloqueiam a conta por 15 minutos.
- **Implementação:** `user_is_locked()`, `register_login_failure()` e
  `reset_login_failures()` em `includes/auth.php`; colunas
  `users.failed_attempts` e `users.locked_until`.
- **Detalhes:** o contador só é incrementado para e-mails existentes; a mensagem
  exibida continua genérica para não revelar a existência da conta. Um login
  bem-sucedido zera o contador e o bloqueio. O bloqueio é verificado **antes**
  da comparação de senha.
- **Auditoria:** falhas geram `login_falha`; tentativas durante o bloqueio geram
  `login_bloqueado`.

### Registro de auditoria das ações
- **Tabela:** `audit_log(id, user_id, acao, entidade, entidade_id, detalhe, ip, created_at)`.
- **Implementação:** `audit_log()` em `includes/audit.php`, chamada em login,
  logout, cadastro, criação/edição/exclusão de chamados, alteração de status e
  resposta do administrador.
- **Privacidade/integridade:** `user_id` é anulável (`ON DELETE SET NULL`), então
  o histórico permanece mesmo se o usuário for removido. O `detalhe` é truncado
  em 255 caracteres e nunca contém senhas.
- **Interface:** página `public/admin-auditoria.php`, restrita ao administrador
  (`require_admin()`), com filtro por ação e paginação.

### Expiração de sessão por inatividade
- **Regra:** 30 minutos sem requisições encerram a sessão.
- **Implementação:** `enforce_session_timeout()` em `includes/auth.php`, chamada
  no `bootstrap.php`; `login_user()` grava `last_activity` e cada requisição
  autenticada o atualiza.
- **UX:** redireciona para `login.php?expirou=1`, que exibe um aviso claro.

### Pesquisa, filtros e paginação
- **Filtros:** busca textual (título/descrição), status, categoria e prioridade.
- **Segurança:** valores de status/categoria/prioridade são validados contra
  listas fixas (`STATUSES`, `CATEGORIAS`, `PRIORIDADES`); a busca é sempre
  parametrizada. Valores inválidos são simplesmente ignorados.
- **Paginação:** `LIMIT`/`OFFSET` vinculados como `PDO::PARAM_INT`;
  `calcular_paginacao()` limita a página ao intervalo válido.
- **Correção relevante:** o MySQL com prepares nativos não aceita o mesmo
  parâmetro nomeado duas vezes, por isso a busca usa
  `:busca_titulo` e `:busca_descricao` separados.

### Testes automatizados
- **Suíte:** `tests/run.php` cobre escape de saída, CSRF, hash/verificação de
  senha, transições de status, paginação, whitelist de filtros, autorização
  (IDOR/edição), bloqueio de login e funções de apresentação.
- **Resultado:** **34/34** testes unitários aprovados.
- **Integração HTTP:** 20 verificações cobrindo bloqueio, auditoria, filtros,
  paginação e timeout — **20/20** aprovadas.

## Auditoria final

- **Data:** 30/11/2026.
- **Checklist oficial:** 12/12 testes aprovados (ver `docs/TESTES.md`).
- **Testes automatizados:** 34/34 aprovados.
- **Testes de integração HTTP:** 20/20 aprovados.
- **Revisão de código:** todas as consultas usam prepared statements; todos os
  handlers POST chamam `require_csrf()`; toda saída dinâmica usa `e()` ou é inteiro.

## Riscos residuais e recomendações

Itens conhecidos e conscientemente fora do escopo do MVP:

| Item | Gravidade | Recomendação |
|------|-----------|--------------|
| `scripts/seed.php` apaga dados existentes | Média (operacional) | Executar apenas em ambiente local; nunca em produção |
| `display_errors` ligado no PHP local | Baixa | Desligar em produção para não vazar caminhos |
| Sem HTTPS no ambiente local | Baixa | Usar HTTPS em produção (cookie `Secure` já automático) |
| Bloqueio por conta pode ser usado para negar acesso a um e-mail conhecido | Baixa | Combinar com rate limiting por IP e CAPTCHA em produção |
| `audit_log` cresce sem limite | Baixa | Definir política de retenção/rotação em produção |
| Timeout de sessão fixo em 30 min | Baixa | Tornar configurável e considerar timeout absoluto |
| Busca textual sem índice de texto completo | Baixa | Para grandes volumes, usar índice FULLTEXT ou mecanismo dedicado |
| Credenciais de teste conhecidas | Baixa | Trocar senhas em qualquer ambiente real |

## Testes de segurança já executados

Ver `docs/TESTES.md` para os resultados detalhados: checklist de 12 itens,
34 testes unitários e 20 testes de integração HTTP.
