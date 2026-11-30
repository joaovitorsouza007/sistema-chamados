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

## Testes pendentes (próximas etapas)

- IDOR: funcionário acessando chamado de outro alterando o ID na URL.
- XSS: inserir HTML/JS na descrição e verificar escape.
- Manipulação de status por funcionário.
- Restrição de edição de chamado em atendimento.
- SQL Injection em formulários.
