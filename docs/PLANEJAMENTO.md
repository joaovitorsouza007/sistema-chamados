# Planejamento

Documento de planejamento do MVP: escopo, backlog priorizado, dependências,
arquitetura, critérios de aceitação e decisões técnicas.

## 1. Contexto e objetivo

Uma empresa precisa de um sistema interno para gerenciar chamados de suporte
técnico. O objetivo é um **MVP Full Stack** em **PHP + MySQL** com autenticação,
autorização e segurança, em que as permissões sejam verificadas no back-end e não
possam ser contornadas pela manipulação da interface ou da URL.

## 2. Perfis e escopo

| Perfil | Pode |
|--------|------|
| Funcionário | Login/logout, abrir chamados, ver os próprios, editar/excluir os próprios **pendentes**, acompanhar status |
| Administrador | Login/logout, ver todos, identificar autor, alterar status, responder, excluir qualquer chamado |

## 3. Backlog priorizado (MoSCoW)

### Must have (entregue)

| ID | Item | Depende de | Status |
|----|------|-----------|--------|
| T01 | Planejamento e definição do MVP | — | ✅ |
| T02 | Modelagem e script SQL (`users`, `tickets`) | T01 | ✅ |
| T03 | Seed seguro (admin, 2 funcionários, chamados) | T02 | ✅ |
| T04 | Conexão PDO centralizada | T02 | ✅ |
| T05 | Cadastro com e-mail único e `password_hash` | T02, T04 | ✅ |
| T06 | Login, logout, regeneração de sessão, redirecionamento por perfil | T02, T04 | ✅ |
| T07 | Proteção de rotas privadas (sessão + perfil) | T06 | ✅ |
| T08 | CRUD de chamados (criar, listar, visualizar) | T02, T04, T06, T07 | ✅ |
| T09 | Edição/exclusão apenas pendente + IDOR | T08 | ✅ |
| T10 | Alteração de status e resposta (admin) | T06, T07, T08 | ✅ |
| T11 | Painel com indicadores dinâmicos por perfil | T02, T04, T06, T07 | ✅ |
| T12 | CSRF em operações que alteram dados | T06 | ✅ |
| T13 | Escape de saída (XSS) | T08, T11 | ✅ |
| T14 | Validação de dados no servidor | T05, T08 | ✅ |

### Should have (entregue)

| ID | Item | Status |
|----|------|--------|
| T15 | Auditoria de segurança (12 testes) | ✅ |
| T16 | README com instruções | ✅ |
| T17 | Documentação (planejamento, segurança, testes, prompts) | ✅ |

### Could have (desafios adicionais — entregue)

| ID | Item | Status |
|----|------|--------|
| T18 | Bloqueio temporário após 5 tentativas de login inválidas (15 min) | ✅ |
| T19 | Registro de auditoria das ações (`audit_log`) + página administrativa | ✅ |
| T20 | Expiração de sessão por inatividade (30 min) | ✅ |
| T21 | Pesquisa textual, filtros (status/categoria/prioridade) e paginação | ✅ |
| T22 | Testes automatizados (34 unitários + 20 de integração HTTP) | ✅ |
| T23 | Redesenho visual responsivo (paleta, cartões, badges, filtros, paginação) | ✅ |

## 4. Dependências

```
T01 Planejamento
 └─ T02 Banco de dados
     ├─ T03 Seed
     ├─ T04 Conexão PDO
     │   ├─ T05 Cadastro
     │   └─ T06 Login/Logout
     │       └─ T07 Proteção de rotas
     │           └─ T08 CRUD de chamados
     │               ├─ T09 Edição/exclusão + IDOR
     │               ├─ T10 Status/resposta (admin)
     │               └─ T11 Painel
     ├─ T12 CSRF
     ├─ T13 XSS
     └─ T14 Validação
T05, T06, T08 → T15 Auditoria → T16/T17 Documentação
T15 → T18–T23 Desafios adicionais (lockout, auditoria, timeout, filtros, testes, visual)
```

## 5. Arquitetura

PHP puro (sem framework) + MySQL, em camadas simples:

```
Apresentação (public/*.php + layout)
        │
Controle (scripts por funcionalidade)
        │
Regras/Segurança (includes/auth.php, security.php, tickets.php)
        │
Persistência (config/database.php → PDO)
        │
MySQL (InnoDB, utf8mb4)
```

Estrutura de pastas:

```
config/     conexão PDO
includes/   bootstrap, segurança, autenticação, regras de chamados, auditoria, layout
public/     páginas acessíveis (DocumentRoot)
scripts/    init.sql, seed.php e migrate.php
tests/      suíte automatizada (tests/run.php)
docs/       documentação
```

## 6. Modelo de dados (resumo)

- `users(id, nome, email UNIQUE, password_hash, perfil ENUM,
  failed_attempts, locked_until, created_at)`
- `tickets(id, user_id FK, titulo, descricao, categoria ENUM, prioridade ENUM,
  status ENUM, resposta, created_at, updated_at)`
- `audit_log(id, user_id FK NULL, acao, entidade, entidade_id, detalhe, ip, created_at)`
- Relação **1:N** (um usuário possui vários chamados).
- `audit_log.user_id` usa `ON DELETE SET NULL` para preservar o histórico.

Detalhes e justificativas em `docs/MODELAGEM.md`.

## 7. Critérios de aceitação

- [x] Login válido cria sessão e redireciona por perfil; senha inválida falha.
- [x] Logout encerra a sessão e bloqueia páginas privadas.
- [x] ID de sessão regenerado no login.
- [x] Cadastro público sempre cria funcionário; e-mail único; senha com hash.
- [x] Funcionário vê apenas os próprios chamados.
- [x] Admin vê todos e identifica o autor.
- [x] Funcionário edita/exclui apenas os próprios pendentes.
- [x] Admin altera status no fluxo Pendente → Em atendimento → Resolvido.
- [x] Admin registra resposta.
- [x] Indicadores calculados dinamicamente por perfil.
- [x] Prepared statements em todas as consultas.
- [x] Escape de saída em todo conteúdo dinâmico.
- [x] CSRF em todos os POST.
- [x] IDOR bloqueado; rotas administrativas protegidas.
- [x] Perfil não pode ser escalado pelo formulário.
- [x] Validação obrigatória no servidor.
- [x] Conta bloqueada por 15 min após 5 tentativas de login inválidas.
- [x] Sessão expira após 30 min de inatividade, com aviso ao usuário.
- [x] Ações relevantes registradas em `audit_log`, com página restrita ao admin.
- [x] Pesquisa, filtros e paginação com valores whitelisted e prepared statements.
- [x] Suíte automatizada (34 unitários) e testes de integração (20) aprovados.
- [x] Interface responsiva e consistente em login, painel, chamados e auditoria.

## 8. Decisões técnicas e justificativas

| Decisão | Justificativa |
|---------|--------------|
| PHP puro + MySQL | Tempo curto; atende aos requisitos sem custo de configuração de framework. |
| PDO com prepared statements | RS04; `EMULATE_PREPARES=false` garante preparo real. |
| Sessões nativas | RS02/RS08 com `session_regenerate_id` e `session_destroy`. |
| Regras centralizadas (`tickets.php`) | Fonte única de autorização, evita divergência (RS03/RS06). |
| `ENUM` para domínios fixos | Validação no banco e simplicidade para o MVP. |
| Perfil fixo no cadastro | RS10: ignora qualquer `perfil` enviado. |
| CSRF com `random_bytes` + `hash_equals` | RS07: token imprevisível, comparação em tempo constante. |
| Escape com `htmlspecialchars` | RS05: impede execução de HTML/JS. |
| Seed em PHP | Permite `password_hash()` em runtime; nenhuma senha versionada. |
| Bloqueio em `users` (5 falhas / 15 min) | Simples e eficaz; dispensa infraestrutura externa de rate limiting. |
| Auditoria em tabela própria | Consultável pela aplicação, com filtro e paginação, sem depender de logs do servidor. |
| Timeout via `last_activity` na sessão | Implementação nativa, sem cron; cada requisição renova o prazo. |
| Filtros com whitelist + `LIMIT/OFFSET` inteiros | Evita injeção e mantém a paginação previsível. |
| Busca com dois parâmetros nomeados | MySQL com prepares nativos não aceita o mesmo placeholder duas vezes. |
| Testes em PHP puro | Sem dependências externas; executam com `php tests/run.php`. |
| CSS moderno e responsivo | Melhora legibilidade e usabilidade sem alterar as regras de segurança. |

## 9. Cronograma executado (120 min)

| Intervalo | Etapa | Entregue |
|-----------|-------|----------|
| 00–10 | Planejamento | Backlog, arquitetura, critérios |
| 10–25 | Banco de dados | `init.sql`, `seed.php`, modelagem |
| 25–50 | Autenticação | Cadastro, login, logout, sessões |
| 50–80 | Funcional | CRUD, painel, permissões |
| 80–105 | Auditoria | 12 testes + documentação de segurança |
| 105–120 | Validação e entrega | Documentação, README, Git |

### Fase extra (pós-MVP): desafios adicionais e redesenho

| Etapa | Entregue |
|-------|----------|
| Banco | Migração idempotente (`migrate.php`), `audit_log`, colunas de bloqueio |
| Segurança | Lockout, timeout de sessão, auditoria de ações |
| Funcional | Busca, filtros, paginação e página de auditoria |
| Qualidade | 34 testes unitários + 20 testes de integração HTTP |
| Visual | Novo CSS responsivo (paleta, cartões, badges, filtros, paginação) |
