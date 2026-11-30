# Modelagem do Banco de Dados

Documento de justificativa da modelagem relacional do sistema de chamados.
SGBD: **MySQL 8.0** · Engine: **InnoDB** · Charset: **utf8mb4**.

## Visão geral

Duas entidades relacionadas por um vínculo **1:N**: um usuário pode possuir
vários chamados, e cada chamado pertence a exatamente um usuário.

```
users (1) ─────< tickets (N)
       id             user_id (FK)
```

## Tabela `users`

| Coluna | Tipo | Restrições | Justificativa |
|--------|------|-----------|---------------|
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Identificador estável e eficiente. `UNSIGNED` dobra o limite e evita valores negativos. |
| `nome` | `VARCHAR(100)` | NOT NULL | Nome de pessoa cabe folgadamente em 100 caracteres; limite evita abuso de armazenamento. |
| `email` | `VARCHAR(150)` | NOT NULL, UNIQUE | RF01 exige e-mail único. 150 caracteres cobrem o padrão de mercado. `UNIQUE` garante a regra no próprio banco. |
| `password_hash` | `VARCHAR(255)` | NOT NULL | Armazena apenas o hash (RS01). 255 caracteres acomodam bcrypt (~60) e futuros algoritmos como Argon2. |
| `perfil` | `ENUM('funcionario','administrador')` | NOT NULL, DEFAULT `'funcionario'` | Restringe os valores válidos no banco e garante o padrão exigido pelo RF01. Impede perfis arbitrários (RS10). |
| `created_at` | `TIMESTAMP` | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Rastreabilidade básica da criação da conta. |

## Tabela `tickets`

| Coluna | Tipo | Restrições | Justificativa |
|--------|------|-----------|---------------|
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Identificador do chamado. |
| `user_id` | `INT UNSIGNED` | NOT NULL, FK → `users(id)` | Autor do chamado (RF03). A FK garante integridade referencial. |
| `titulo` | `VARCHAR(200)` | NOT NULL | Resumo curto do problema; 200 caracteres é suficiente. |
| `descricao` | `TEXT` | NOT NULL | Descrição pode ser longa; `TEXT` comporta até ~64 KB. |
| `categoria` | `ENUM('hardware','software','rede','outros')` | NOT NULL | RF03 fixa exatamente essas quatro categorias. `ENUM` impede valores inválidos. |
| `prioridade` | `ENUM('baixa','media','alta')` | NOT NULL | RF03 fixa as três prioridades. |
| `status` | `ENUM('pendente','em_atendimento','resolvido')` | NOT NULL, DEFAULT `'pendente'` | RF04 exige criação como pendente e fluxo controlado. `DEFAULT` garante a regra. |
| `resposta` | `TEXT` | NULL | Resposta do administrador (RF03). `NULL` representa "sem resposta". |
| `created_at` | `TIMESTAMP` | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Data de abertura (RF03). |
| `updated_at` | `TIMESTAMP` | NOT NULL, DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | Atualizada automaticamente a cada alteração (ex.: mudança de status). |

## Chaves e integridade

- **Chaves primárias:** `users.id` e `tickets.id` (surrogate keys estáveis).
- **Chave estrangeira:** `tickets.user_id → users.id`.
  - `ON DELETE RESTRICT`: impede excluir um usuário que ainda possua chamados,
    preservando o histórico. (Não há funcionalidade de exclusão de usuário no MVP,
    mas a restrição protege contra perda acidental.)
  - `ON UPDATE CASCADE`: mantém a consistência caso o `id` do usuário mude
    (situação rara, mas correta).
- **Índices adicionais:**
  - `idx_tickets_user_id`: acelera "meus chamados" (RF03/RF05).
  - `idx_tickets_status`: acelera os indicadores do painel (RF05).
  - `idx_tickets_created_at`: acelera ordenação por data.
  - `idx_users_perfil`: acelera filtragens por perfil.

## Decisões de tipos de dados

- **`ENUM` para categoria, prioridade, status e perfil:** valida no nível do banco,
  reduz erros de digitação e facilita consultas por valor. Alternativa seria uma
  tabela de domínio, mas para um MVP com valores fixos o `ENUM` é mais simples.
- **`INT UNSIGNED` para chaves:** suficiente para o volume esperado e mais leve
  que `BIGINT`.
- **`utf8mb4`:** suporta acentos e caracteres especiais (nomes em português).
- **`InnoDB`:** suporta transações e chaves estrangeiras, essencial para o seed
  atômico e para a integridade referencial.

## Seed (dados iniciais)

O arquivo `scripts/seed.php` insere, de forma transacional:

- **Roberto Almeida** (`roberto@empresa.com`) — administrador
- **Carlos Pereira** (`carlos@empresa.com`) — funcionário
- **Mariana Costa** (`mariana@empresa.com`) — funcionário
- 4 chamados de exemplo cobrindo os três status, com Carlos e Mariana possuindo
  chamados **distintos** (necessário para o teste de IDOR da auditoria).

As senhas de teste são convertidas com `password_hash()` em tempo de execução;
nenhum hash fixo ou senha em texto puro é gravado no repositório.
