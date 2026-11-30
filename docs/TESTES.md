# Testes

Registro dos testes executados, com resultados observados.
Ambiente: PHP 8.2.35 · MySQL 8.0.46 · servidor embutido `php -S 127.0.0.1:8000`.

## Testes de autenticação e autorização (Etapa 3)

| # | Teste | Ação | Esperado | Resultado |
|---|-------|------|----------|-----------|
| 1 | Acesso sem autenticação | GET `dashboard.php` sem sessão | 302 → `login.php` | ✅ 302 → `login.php` |
| 2 | Credenciais inválidas | POST login com senha errada | 200 + mensagem genérica | ✅ 200 + "Credenciais invalidas" |
| 3 | Login admin válido | POST login `roberto@empresa.com` | 302 → `admin.php` | ✅ 302 → `admin.php` |
| 4 | Escalonamento de privilégios | POST cadastro com `perfil=administrador` | Perfil gravado como `funcionario` | ✅ perfil = `funcionario` |
| 5 | Rota administrativa por funcionário | GET `admin.php` como Carlos | 403 | ✅ 403 |
| 6 | Logout | POST `logout.php` + CSRF | 302 → `login.php`; sessão invalidada | ✅ 302; `dashboard.php` volta a redirecionar |
| 7 | CSRF ausente | POST login sem token | 403 | ✅ 403 |

## Evidências (execução real)

```
=== 1) Acesso a pagina privada SEM autenticacao ===
dashboard.php sem sessao: 302 -> http://127.0.0.1:8000/login.php

=== 2) Login com credenciais INVALIDAS ===
status: 200 | mensagem generica exibida: True

=== 3) Login ADMIN valido ===
login admin: 302 -> http://127.0.0.1:8000/admin.php
admin.php como admin: 200

=== 4) Escalonamento de privilegios no cadastro (perfil=administrador) ===
cadastro com perfil=administrador: 302 -> http://127.0.0.1:8000/login.php?cadastro=1
perfil gravado no banco: 'funcionario'

=== 5) Funcionario acessando rota administrativa ===
admin.php como funcionario: 403

=== 6) Logout e invalidacao da sessao ===
logout: 302 -> http://127.0.0.1:8000/login.php
dashboard apos logout: 302 -> http://127.0.0.1:8000/login.php

=== 7) CSRF ausente/invalido em POST ===
login POST sem token CSRF: 403
```

## Testes de CRUD, IDOR e XSS (Etapa 4)

| # | Teste | Ação | Esperado | Resultado |
|---|-------|------|----------|-----------|
| 1 | Abertura de chamado | Carlos cria chamado | 302 → dashboard; autor/status definidos pelo servidor | ✅ `user_id=2`, `status=pendente` |
| 2 | Isolamento de listagem | Dashboard de Carlos | Vê os próprios; não vê os da Mariana | ✅ vê "Teste XSS"; não vê "Instalacao de software" |
| 3 | IDOR | Carlos acessa `chamado.php?id=3` (da Mariana) | 403 | ✅ 403 |
| 4 | Restrição de edição | Carlos edita chamado `em_atendimento` | 403 | ✅ 403 |
| 5 | Edição do próprio pendente | Carlos edita seu chamado | Atualiza título/categoria/prioridade | ✅ `Teste XSS editado / rede / alta` |
| 6 | XSS | Descrição com `<script>` | Saída escapada | ✅ `&lt;script&gt;`, sem script cru |
| 7 | Visão do admin | Admin abre painel | Vê todos os chamados | ✅ vê Carlos e Mariana |
| 8 | Alteração de status | Admin: pendente → em atendimento | Status atualizado | ✅ `em_atendimento` |
| 9 | Transição inválida | Admin: em atendimento → pendente | Rejeitada; status inalterado | ✅ erro exibido; `em_atendimento` |
| 10 | Resposta do admin | Admin registra resposta | Persistida | ✅ resposta gravada |
| 11 | Rota admin por funcionário | Carlos GET e POST `admin-chamado.php` | 403; status inalterado | ✅ 403 / 403 / inalterado |
| 12 | Exclusão pelo admin | Admin exclui chamado | Removido | ✅ 0 registros restantes |

## Testes pendentes (auditoria final)

- SQL Injection em formulários (entradas especiais).
- CSRF em operações de chamado (POST sem token).
- Tentativa de alterar `user_id`/`status` via parâmetros manipulados.
- Revisão geral de código na auditoria de segurança.
