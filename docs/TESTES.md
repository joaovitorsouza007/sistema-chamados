# Testes

Registro dos testes executados, com resultados observados.

- **Ambiente:** PHP 8.2.35 · MySQL 8.0.46 · servidor embutido `php -S 127.0.0.1:8000`.
- **Data da auditoria:** 30/11/2026.
- **Escopo:** aplicação local desenvolvida nesta atividade.

---

## 1. Checklist de auditoria de segurança (12 testes oficiais)

Formato conforme a seção 8 da atividade.

### 1. Acesso sem autenticação
- **Teste:** acessar diretamente uma página privada sem login.
- **Esperado:** o acesso deve ser bloqueado.
- **Obtido:** `302` → `login.php`.
- [ ] Não testado  **[x] Aprovado**  [ ] Falhou

### 2. Credenciais inválidas
- **Teste:** tentar login com senha incorreta.
- **Esperado:** a autenticação deve falhar.
- **Obtido:** `200` com "Credenciais invalidas"; sessão não criada.
- [ ] Não testado  **[x] Aprovado**  [ ] Falhou

### 3. Armazenamento de senhas
- **Teste:** inspecionar os registros da tabela de usuários.
- **Esperado:** nenhuma senha em texto puro.
- **Obtido:** todos os `password_hash` começam com `$2y$` (bcrypt); nenhum registro contém a senha em texto puro.
- [ ] Não testado  **[x] Aprovado**  [ ] Falhou

### 4. Acesso a registros de terceiros (IDOR)
- **Teste:** como Carlos, acessar um chamado de Mariana alterando o identificador.
- **Esperado:** o acesso deve ser negado.
- **Obtido:** `403` em `chamado.php?id=3`.
- [ ] Não testado  **[x] Aprovado**  [ ] Falhou

### 5. Escalonamento de privilégios
- **Teste:** cadastrar funcionário manipulando o campo de perfil da requisição.
- **Esperado:** o usuário deve continuar funcionário.
- **Obtido:** `perfil` gravado no banco = `funcionario`, apesar de `perfil=administrador` enviado.
- [ ] Não testado  **[x] Aprovado**  [ ] Falhou

### 6. Acesso administrativo indevido
- **Teste:** como funcionário, acessar diretamente uma rota administrativa.
- **Esperado:** o acesso deve ser negado.
- **Obtido:** `403` em `admin.php` e `admin-chamado.php`.
- [ ] Não testado  **[x] Aprovado**  [ ] Falhou

### 7. Manipulação de status
- **Teste:** tentar alterar status usando uma conta de funcionário.
- **Esperado:** a operação deve ser rejeitada pelo servidor.
- **Obtido:** `403`; status do chamado permaneceu `pendente`.
- [ ] Não testado  **[x] Aprovado**  [ ] Falhou

### 8. SQL Injection
- **Teste:** testar entradas especiais nos formulários e verificar as consultas.
- **Esperado:** entradas tratadas como dados, sem alterar a consulta SQL.
- **Obtido:** login com `' OR '1'='1' -- ` falha ("Credenciais invalidas"), não autentica e não altera o banco.
- [ ] Não testado  **[x] Aprovado**  [ ] Falhou

### 9. Cross-Site Scripting (XSS)
- **Teste:** inserir HTML/JavaScript de teste na descrição.
- **Esperado:** o conteúdo não deve ser executado pelo navegador.
- **Obtido:** `<script>` renderizado como `&lt;script&gt;`; nenhum script cru na saída.
- [ ] Não testado  **[x] Aprovado**  [ ] Falhou

### 10. CSRF
- **Teste:** enviar requisição de alteração sem token válido.
- **Esperado:** a operação deve ser rejeitada.
- **Obtido:** `403` em POST de login e de abertura de chamado sem token.
- [ ] Não testado  **[x] Aprovado**  [ ] Falhou

### 11. Restrição de edição
- **Teste:** tentar editar ou excluir chamado em atendimento.
- **Esperado:** a operação deve ser rejeitada para funcionários.
- **Obtido:** `403` no GET de edição e no POST de exclusão; chamado permaneceu intacto.
- [ ] Não testado  **[x] Aprovado**  [ ] Falhou

### 12. Encerramento da sessão
- **Teste:** fazer logout e acessar novamente uma página privada.
- **Esperado:** o usuário deve precisar se autenticar novamente.
- **Obtido:** após logout, `dashboard.php` retorna `302` → `login.php`.
- [ ] Não testado  **[x] Aprovado**  [ ] Falhou

### Total

**12 aprovados / 0 reprovados / 0 não testados (12 testes).**

---

## 2. Testes de autenticação e autorização (Etapa 3)

| # | Teste | Esperado | Resultado |
|---|-------|----------|-----------|
| 1 | Acesso sem autenticação | 302 → `login.php` | ✅ |
| 2 | Credenciais inválidas | 200 + mensagem genérica | ✅ |
| 3 | Login admin válido | 302 → `admin.php` | ✅ |
| 4 | Cadastro com `perfil=administrador` | gravado como `funcionario` | ✅ |
| 5 | Funcionário em rota admin | 403 | ✅ |
| 6 | Logout | 302; sessão invalidada | ✅ |
| 7 | POST sem token CSRF | 403 | ✅ |

## 3. Testes de CRUD, IDOR e XSS (Etapa 4)

| # | Teste | Esperado | Resultado |
|---|-------|----------|-----------|
| 1 | Abertura de chamado | autor/status definidos pelo servidor | ✅ `user_id=2`, `pendente` |
| 2 | Isolamento de listagem | vê os próprios, não os da Mariana | ✅ |
| 3 | IDOR | 403 | ✅ |
| 4 | Editar chamado em atendimento | 403 | ✅ |
| 5 | Editar próprio pendente | campos atualizados | ✅ |
| 6 | XSS | saída escapada | ✅ |
| 7 | Visão global do admin | vê todos | ✅ |
| 8 | Alterar status | atualizado | ✅ |
| 9 | Transição inválida | rejeitada, status inalterado | ✅ |
| 10 | Resposta do admin | persistida | ✅ |
| 11 | Rota admin por funcionário (GET/POST) | 403 | ✅ |
| 12 | Exclusão pelo admin | removido | ✅ |

---

## 4. Evidências de execução (auditoria final)

```
===== CHECKLIST DE AUDITORIA (12 TESTES) =====

[APROVADO] 1. Acesso sem autenticacao a pagina privada (bloqueado)
[APROVADO] 2. Credenciais invalidas (autenticacao falha)
[APROVADO] 3. Senhas armazenadas apenas como hash bcrypt (sem texto puro)
[APROVADO] 4. IDOR: Carlos acessando chamado da Mariana (negado)
[APROVADO] 5. Escalonamento de privilegios (perfil manipulado ignorado)
[APROVADO] 6. Funcionario acessando rota administrativa (negado)
[APROVADO] 7. Funcionario tentando alterar status (rejeitado pelo servidor)
[APROVADO] 8. SQL Injection (entrada tratada como dado, login falha)
[APROVADO] 9. XSS (HTML/JS escapado, nao executado)
[APROVADO] 10. CSRF (POST sem token rejeitado)
[APROVADO] 11. Edicao/exclusao de chamado em atendimento (rejeitada)
[APROVADO] 12. Logout encerra a sessao (pagina privada exige novo login)

===== RESULTADO =====
Aprovados: 12 / 12
Reprovados: 0 / 12
```

---

## 5. Testes automatizados (desafios adicionais)

- **Comando:** `php tests/run.php`
- **Escopo:** funções puras de segurança, autorização e apresentação (sem banco).
- **Resultado:** **34/34 aprovados**.

| Grupo | Testes | Resultado |
|-------|--------|-----------|
| Escape de saída (XSS) | 3 | ✅ |
| CSRF (`csrf_verify`) | 3 | ✅ |
| Hash e verificação de senha | 3 | ✅ |
| Transições de status | 3 | ✅ |
| Paginação | 4 | ✅ |
| Whitelist de filtros | 3 | ✅ |
| Autorização / IDOR / edição | 8 | ✅ |
| Bloqueio de login | 3 | ✅ |
| Apresentação (iniciais, rótulos) | 4 | ✅ |

Evidência:

```
===== TESTES AUTOMATIZADOS =====

[OK]    e() escapa tags HTML
[OK]    e() escapa aspas simples e duplas
[OK]    e() trata null como string vazia
[OK]    csrf_verify aceita token identico
[OK]    csrf_verify rejeita token diferente
[OK]    csrf_verify rejeita token nulo
[OK]    password_hash gera hash verificavel
[OK]    password_verify rejeita senha errada
[OK]    hash bcrypt nao contem a senha em texto puro
[OK]    pendente -> em_atendimento
[OK]    em_atendimento -> resolvido
[OK]    resolvido nao possui transicao
[OK]    calcular_paginacao primeira pagina
[OK]    calcular_paginacao ultima pagina
[OK]    calcular_paginacao limita pagina fora do intervalo
[OK]    calcular_paginacao com total zero
[OK]    filtro valido gera WHERE e parametro
[OK]    filtro com valor invalido e ignorado
[OK]    filtro por usuario restringe a consulta
[OK]    funcionario acessa o proprio chamado
[OK]    funcionario NAO acessa chamado de terceiro (IDOR)
[OK]    administrador acessa qualquer chamado
[OK]    visitante nao acessa chamado
[OK]    funcionario edita o proprio chamado pendente
[OK]    funcionario NAO edita chamado em atendimento
[OK]    funcionario NAO edita chamado de terceiro
[OK]    administrador NAO edita conteudo de chamado
[OK]    conta sem locked_until nao esta bloqueada
[OK]    conta com bloqueio futuro esta bloqueada
[OK]    conta com bloqueio expirado esta liberada
[OK]    iniciais extrai primeira e ultima palavra
[OK]    iniciais de nome unico usa uma letra
[OK]    rotulo_status traduz os tres status
[OK]    rotulo_acao_auditoria traduz acoes conhecidas

===== RESULTADO =====
Aprovados: 34 / 34
Reprovados: 0 / 34
```

---

## 6. Testes de integração HTTP (desafios adicionais)

- **Ambiente:** servidor embutido `php -S 127.0.0.1:8000 -t public`.
- **Método:** requisições reais via `curl`, com cookie jar e token CSRF.
- **Resultado:** **20/20 aprovados**.

| # | Teste | Resultado |
|---|-------|-----------|
| 1 | Cadastro de usuário de teste | ✅ 302 → `login.php?cadastro=1` |
| 2 | Evento `cadastro` na auditoria | ✅ |
| 3 | Conta bloqueada no banco após 5 falhas | ✅ `locked_until` futuro |
| 4 | Login correto durante bloqueio é recusado | ✅ |
| 5 | Falhas de login registradas (≥5) | ✅ |
| 6 | Tentativa bloqueada registrada | ✅ |
| 7 | Admin acessa auditoria | ✅ 200 |
| 8 | Auditoria lista eventos | ✅ |
| 9 | Funcionário não acessa auditoria | ✅ 403 |
| 10 | Filtro de auditoria por ação | ✅ |
| 11 | Filtro `status=em_atendimento` | ✅ |
| 12 | Busca textual por título | ✅ |
| 13 | Filtro inválido é ignorado | ✅ |
| 14 | Busca do admin | ✅ |
| 15 | Paginação exibe link da página 2 | ✅ |
| 16 | Página 2 carrega registros restantes | ✅ |
| 17 | Página fora do intervalo é tratada | ✅ 200 |
| 18 | Arquivo de sessão localizado | ✅ |
| 19 | Sessão inativa expira (302 → `expirou=1`) | ✅ |
| 20 | Aviso de sessão expirada é exibido | ✅ |

Evidência:

```
===== TESTES DE INTEGRACAO (DESAFIOS ADICIONAIS) =====

[OK]    Cadastro de usuario de teste (302 -> login?cadastro=1)
[OK]    Evento 'cadastro' registrado na auditoria
[OK]    Conta bloqueada no banco apos 5 falhas (locked_until futuro)
[OK]    Login com senha correta durante bloqueio e recusado
[OK]    Falhas de login registradas na auditoria (>=5)
[OK]    Tentativa bloqueada registrada na auditoria
[OK]    Admin acessa pagina de auditoria (200)
[OK]    Pagina de auditoria lista eventos
[OK]    Funcionario NAO acessa auditoria (403)
[OK]    Filtro de auditoria por acao funciona
[OK]    Filtro status=em_atendimento mostra apenas o chamado correto
[OK]    Busca textual encontra 'Impressora indisponivel'
[OK]    Filtro com valor invalido e ignorado (mostra todos)
[OK]    Admin busca por titulo
[OK]    Pagina 1 exibe controle de paginacao (link pagina=2)
[OK]    Pagina 2 carrega chamados restantes
[OK]    Pagina fora do intervalo e tratada (200, sem erro)
[OK]    Arquivo de sessao localizado
[OK]    Sessao inativa expira e redireciona (302 -> expirou=1)
[OK]    Aviso de sessao expirada e exibido

===== RESULTADO =====
Aprovados: 20
Reprovados: 0
```

---

## 7. Reauditoria após os desafios adicionais

Após as mudanças (bloqueio, auditoria, timeout, filtros, paginação e novo
layout), o checklist oficial foi executado novamente: **12/12 aprovados**, sem
regressões.

### Total geral

| Suíte | Aprovados | Total |
|-------|-----------|-------|
| Checklist oficial de auditoria | 12 | 12 |
| Testes automatizados | 34 | 34 |
| Testes de integração HTTP | 20 | 20 |
| **Total** | **66** | **66** |
