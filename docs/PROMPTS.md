# Prompts

Registro dos principais prompts utilizados no desenvolvimento assistido por IA,
organizados por etapa. Os prompts de referência da atividade foram adaptados
conforme as necessidades identificadas.

## Etapa 1 — Planejamento

> "Analise os requisitos da atividade fornecida. Tenho 120 minutos para
> desenvolver a aplicação usando PHP e MySQL. Organize um backlog técnico
> priorizado, identifique as dependências entre as funcionalidades, proponha uma
> arquitetura simples e defina critérios de aceitação. Ainda não escreva código.
> Apresente as decisões técnicas e suas justificativas."

**Resultado:** backlog MoSCoW, mapa de dependências, arquitetura em camadas,
critérios de aceitação e tabela de decisões (consolidados em `PLANEJAMENTO.md`).

## Etapa 2 — Modelagem

> "Com base nos requisitos e no planejamento aprovado, proponha a modelagem
> relacional do banco de dados MySQL. Justifique os tipos de dados, chaves e
> restrições. Gere o script SQL de criação das tabelas e um script seguro de
> inicialização contendo um administrador, dois funcionários e chamados de
> exemplo. Utilize apenas dados fictícios."

**Resultado:** `scripts/init.sql` (DDL) e `scripts/seed.php` (seed com
`password_hash`), além de `docs/MODELAGEM.md`.

## Etapa 3 — Autenticação

> "Implemente a próxima funcionalidade do backlog aprovado (cadastro, login,
> logout e sessões). Respeite os requisitos de segurança e a arquitetura
> definida. Não modifique funcionalidades já validadas sem necessidade. Ao
> concluir, explique quais arquivos foram criados ou alterados, quais decisões
> foram tomadas e como testar manualmente."

**Resultado:** `includes/auth.php`, `includes/security.php`, `includes/bootstrap.php`,
`includes/layout.php`, páginas de login/cadastro/logout e testes de autenticação.

## Etapa 4 — Implementação incremental (CRUD)

> "Implemente o CRUD de chamados, o painel com indicadores e as permissões por
> perfil. Garanta verificação de propriedade (IDOR) e que status/autor não sejam
> controlados pelo formulário. Explique os arquivos e como testar."

**Resultado:** `includes/tickets.php`, páginas de chamados (funcionário e admin),
painel com indicadores e testes de CRUD/IDOR/XSS.

## Etapa 5 — Auditoria de segurança

> "Atue como um auditor de segurança de aplicações web. Analise exclusivamente o
> código deste projeto local. Verifique autenticação, autorização, SQL Injection,
> XSS, CSRF, IDOR, gerenciamento de sessões e escalonamento de privilégios. Não
> presuma que a aplicação está segura. Identifique falhas concretas, indique os
> arquivos afetados, classifique a gravidade e proponha testes locais. Não altere
> o código até que eu aprove as correções."

**Resultado:** execução dos 12 testes do checklist oficial (12/12 aprovados),
revisão de código (consultas parametrizadas, CSRF em todos os POST, escape de
saída) e registro em `TESTES.md` e `SEGURANCA.md`.

## Etapa 6 — Desafios adicionais e redesenho visual

> "Implemente todos os desafios adicionais da atividade: bloqueio temporário
> após tentativas de login inválidas, registro de auditoria das ações,
> expiração de sessão por inatividade, pesquisa/filtragem, paginação e testes
> automatizados. Mantenha as verificações de segurança no back-end, use apenas
> dados fictícios e não introduza credenciais reais. Ao final, melhore o visual
> do sistema com um layout moderno e responsivo. Explique os arquivos alterados,
> as decisões e como testar."

**Resultado:**
- `scripts/migrate.php` + `audit_log` + colunas de bloqueio em `users`;
- `includes/auth.php` com lockout (5 falhas / 15 min) e timeout (30 min);
- `includes/audit.php` e `public/admin-auditoria.php`;
- filtros e paginação em `includes/tickets.php`, `dashboard.php` e `admin.php`;
- `tests/run.php` (34 testes) e 20 testes de integração HTTP;
- `public/assets/style.css` redesenhado (paleta indigo/slate, cartões, badges,
  filtros, paginação e responsividade);
- documentação atualizada (`TESTES.md`, `SEGURANCA.md`, `PLANEJAMENTO.md`, `README.md`).

## Observações sobre o uso da IA

- O desenvolvimento foi incremental, etapa por etapa, com validação a cada passo.
- Cada funcionalidade foi testada manualmente/automatizada antes de avançar.
- A afirmação da IA de que o código é seguro não substituiu os testes: os 12
  itens do checklist foram executados de fato contra a aplicação local.
- As decisões técnicas estão justificadas em `PLANEJAMENTO.md`, `MODELAGEM.md` e
  `SEGURANCA.md`.
