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

> **Auditoria de segurança:** 12/12 testes do checklist oficial aprovados.
> Resultados em [`docs/TESTES.md`](docs/TESTES.md).

## Stack

- PHP (puro, sem framework)
- MySQL (InnoDB)
- PDO com prepared statements
- Sessões nativas do PHP

## Estrutura do projeto

```
.
├── config/
│   └── database.php          # Conexão PDO (singleton)
├── includes/
│   ├── bootstrap.php         # Carrega tudo e inicia a sessão
│   ├── security.php          # XSS, CSRF, validação, flash
│   ├── auth.php              # Sessão, login/logout, autorização
│   ├── tickets.php           # Regras e autorização dos chamados
│   └── layout.php            # Cabeçalho/rodapé compartilhados
├── public/
│   ├── index.php             # Redireciona conforme sessão/perfil
│   ├── login.php             # Login
│   ├── cadastro.php          # Cadastro (sempre funcionário)
│   ├── logout.php            # Logout (POST + CSRF)
│   ├── dashboard.php         # Chamados e indicadores do funcionário
│   ├── novo-chamado.php      # Abertura de chamado
│   ├── chamado.php           # Detalhe (com verificação de propriedade)
│   ├── editar-chamado.php    # Edição/exclusão de chamado pendente
│   ├── admin.php             # Painel com todos os chamados
│   ├── admin-chamado.php     # Status, resposta e exclusão (admin)
│   └── assets/style.css      # Estilo
├── scripts/
│   ├── init.sql              # Criação do banco e tabelas
│   └── seed.php              # Dados iniciais (admin, funcionários, chamados)
├── docs/                     # Planejamento, modelagem, segurança, testes, prompts
└── README.md
```

## Requisitos

- PHP 8.1+ (testado em 8.2.35)
- MySQL 8.0+
- Extensão PDO MySQL habilitada

## Instalação e execução

```bash
# 1. Criar o banco e as tabelas
mysql -u root -p < scripts/init.sql

# 2. Popular com dados de exemplo (admin, funcionários e chamados)
php scripts/seed.php

# 3. Subir o servidor embutido do PHP
php -S 127.0.0.1:8000 -t public
```

Acesse http://127.0.0.1:8000 e faça login.

### Credenciais de teste (dados fictícios)

| Perfil | E-mail | Senha |
|--------|--------|-------|
| Administrador | `roberto@empresa.com` | `Admin@123` |
| Funcionário | `carlos@empresa.com` | `Carlos@123` |
| Funcionário | `mariana@empresa.com` | `Mariana@123` |

### Configuração de conexão

As credenciais são lidas de variáveis de ambiente, com valores padrão locais:

| Variável | Padrão |
|----------|--------|
| `DB_HOST` | `127.0.0.1` |
| `DB_PORT` | `3306` |
| `DB_NAME` | `sistema_chamados` |
| `DB_USER` | `root` |
| `DB_PASS` | (vazio) |

> Em produção, defina as variáveis de ambiente e nunca versione senhas reais.

## Documentação

- `docs/PLANEJAMENTO.md` — backlog técnico e decisões de arquitetura
- `docs/MODELAGEM.md` — modelagem relacional e justificativas
- `docs/SEGURANCA.md` — medidas de segurança e justificativas
- `docs/TESTES.md` — resultados dos testes de segurança
- `docs/PROMPTS.md` — principais prompts utilizados

## Autor

João Vitor Souza da Silva
