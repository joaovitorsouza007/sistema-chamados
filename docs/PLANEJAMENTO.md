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

### Could have (desafios adicionais — não implementados por tempo)

- Bloqueio temporário após tentativas de login inválidas.
- Registro de auditoria das ações.
- Expiração de sessão por inatividade.
- Pesquisa/filtragem e paginação.
- Testes automatizados.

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
includes/   bootstrap, segurança, autenticação, regras de chamados, layout
public/     páginas acessíveis (DocumentRoot)
scripts/    init.sql e seed.php
docs/       documentação
```

## 6. Modelo de dados (resumo)

- `users(id, nome, email UNIQUE, password_hash, perfil ENUM, created_at)`
- `tickets(id, user_id FK, titulo, descricao, categoria ENUM, prioridade ENUM,
  status ENUM, resposta, created_at, updated_at)`
- Relação **1:N** (um usuário possui vários chamados).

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
| CSS mínimo | Avaliação prioriza segurança e validação, não visual. |

## 9. Cronograma executado (120 min)

| Intervalo | Etapa | Entregue |
|-----------|-------|----------|
| 00–10 | Planejamento | Backlog, arquitetura, critérios |
| 10–25 | Banco de dados | `init.sql`, `seed.php`, modelagem |
| 25–50 | Autenticação | Cadastro, login, logout, sessões |
| 50–80 | Funcional | CRUD, painel, permissões |
| 80–105 | Auditoria | 12 testes + documentação de segurança |
| 105–120 | Validação e entrega | Documentação, README, Git |
