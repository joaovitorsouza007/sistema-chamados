# Sistema de Chamados — MVP Full Stack

Sistema interno de gerenciamento de chamados de suporte técnico, desenvolvido em **PHP + MySQL** como Atividade Final da disciplina de Desenvolvimento Full Stack.

## Objetivo

Aplicação funcional com autenticação, autorização e segurança, garantindo que as permissões sejam verificadas no back-end e não possam ser contornadas pela manipulação da interface ou da URL.

## Perfis de usuário

- **Funcionário:** abre chamados, visualiza/edita/exclui apenas os próprios chamados pendentes e acompanha o status.
- **Administrador:** visualiza todos os chamados, identifica o autor, altera status, registra resposta e exclui qualquer chamado.

## Requisitos de segurança implementados

| ID | Requisito | Implementação |
|----|-----------|---------------|
| RS01 | Proteção de senhas | `password_hash()` / `password_verify()` |
| RS02 | Páginas privadas | Validação de sessão no back-end |
| RS03 | Controle de permissões | Autorização baseada em perfil |
| RS04 | SQL Injection | PDO + prepared statements |
| RS05 | XSS | Escape de saída com `htmlspecialchars()` |
| RS06 | IDOR | Verificação de propriedade dos registros |
| RS07 | CSRF | Tokens em operações que alteram dados |
| RS08 | Sessão | Regeneração de ID no login e invalidação no logout |
| RS09 | Validação | Validação obrigatória no servidor |
| RS10 | Escalonamento de privilégios | Perfil nunca aceito do formulário público |

## Stack

- PHP (puro, sem framework)
- MySQL (InnoDB)
- PDO com prepared statements
- Sessões nativas do PHP

## Estrutura do projeto

```
.
├── config/          # Conexão PDO
├── includes/        # Autenticação, sessão, CSRF, validação
├── public/          # Páginas acessíveis (login, dashboard, chamados, admin)
├── scripts/         # Scripts SQL de criação e seed
├── docs/            # Planejamento, segurança, testes e prompts
└── README.md
```

## Instalação (a preencher na etapa de implementação)

```bash
# 1. Criar o banco e as tabelas
mysql -u root -p < scripts/init.sql

# 2. Configurar credenciais em config/database.php

# 3. Subir o servidor embutido do PHP
php -S localhost:8000 -t public
```

## Documentação

- `docs/PLANEJAMENTO.md` — backlog técnico e decisões de arquitetura
- `docs/SEGURANCA.md` — medidas de segurança e justificativas
- `docs/TESTES.md` — resultados dos testes de segurança
- `docs/PROMPTS.md` — principais prompts utilizados

## Autor

João Vitor Souza da Silva
