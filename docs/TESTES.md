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
