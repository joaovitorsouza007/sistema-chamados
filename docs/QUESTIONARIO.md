# Questionário de verificação de aprendizagem

Respostas sobre as decisões de segurança e arquitetura do sistema de chamados.

---

## 1. Qual é a diferença entre autenticação e autorização?

**Resposta:** Autenticação é provar quem você é: no sistema, é o login com
e-mail e senha. Autorização é decidir o que você pode fazer depois de entrar:
ver apenas os próprios chamados, acessar o painel admin, editar ou excluir.
Primeiro o sistema autentica, depois verifica as permissões.

---

## 2. Por que as senhas não devem ser armazenadas em texto puro?

**Resposta:** Porque, se alguém invadir o banco, leva todas as senhas de uma vez.
E muita gente usa a mesma senha em vários sites, então o problema cresce. Por
isso guardo só o hash gerado pelo `password_hash()`. No login, o
`password_verify()` confere a senha sem precisar dela em texto puro.

---

## 3. Qual é a diferença entre hashing e criptografia?

**Resposta:** Hash é só de ida: não dá para voltar ao valor original, apenas
comparar. Criptografia é de ida e volta: com a chave, dá para recuperar o
conteúdo. Senha não precisa ser recuperada, só conferida, então uso hash. Se eu
usasse criptografia, quem tivesse a chave conseguiria ler todas as senhas.

---

## 4. Como o sistema identifica o usuário autenticado?

**Resposta:** Pela sessão do PHP. Depois do login, o sistema regenera o ID da
sessão e guarda id, nome, e-mail e perfil em `$_SESSION['user']`. O navegador
fica com o cookie `CHAMADOS_SESSID`, e cada página lê esse dado para saber quem
está logado.

---

## 5. Em qual arquivo é realizada a verificação das permissões?

**Resposta:** Em `includes/auth.php`, que tem `require_login()`, `require_admin()`
e `is_admin()`, e em `includes/tickets.php`, que tem `pode_acessar_chamado()` e
`pode_editar_chamado()`. As páginas chamam essas funções antes de mostrar ou
alterar qualquer coisa.

---

## 6. Por que ocultar um botão não impede uma operação indevida?

**Resposta:** Porque o botão está no navegador, e o usuário pode mexer nele ou
mandar a requisição direto. Esconder só evita cliques por engano. Quem protege
de verdade é o servidor, que confere a permissão em toda requisição.

---

## 7. O que acontece se um funcionário alterar o ID de um chamado na URL?

**Resposta:** O sistema compara o dono do chamado com o usuário da sessão. Se não
for o dono e não for admin, retorna 403 e não mostra nada. Na edição e na
exclusão é a mesma coisa, e ainda exige que o chamado esteja pendente. No teste,
Carlos tentou abrir o chamado da Mariana e recebeu 403.

---

## 8. Como prepared statements ajudam a prevenir SQL Injection?

**Resposta:** Porque o SQL vai separado dos valores. O banco recebe a consulta
pronta e trata o que o usuário digitou como dado, não como comando. Assim, um
texto como `' OR '1'='1' --` vira só um e-mail inválido. Uso PDO com prepares
nativos e ainda valido os filtros com listas fixas de valores.

---

## 9. Qual é a finalidade de um token CSRF?

**Resposta:** Impedir que outro site use a sua sessão para fazer uma ação sem
você querer, como excluir um chamado. O token é aleatório, fica na sessão e vai
junto no formulário. Antes de aceitar o POST, o servidor confere o token com
`hash_equals()`.

---

## 10. Como sua aplicação impede que um funcionário se torne administrador?

**Resposta:** O cadastro não tem campo de perfil, e o servidor grava
`funcionario` fixo, ignorando qualquer `perfil` que alguém tente enviar. Não
existe tela para mudar perfil; o admin só é criado pelo seed. As permissões são
lidas do banco e da sessão, nunca do formulário.

---

## 11. Por que a validação de formulários no front-end não é suficiente?

**Resposta:** Porque o usuário controla o navegador: dá para tirar o `required`,
desligar o JavaScript ou mandar a requisição na mão. A validação no front é só
conveniência. O servidor precisa validar tudo de novo.

---

## 12. Como você garante que o logout encerra a sessão?

**Resposta:** O logout é POST com CSRF. Ele limpa a sessão, apaga o cookie e
chama `session_destroy()`. Depois disso, qualquer página privada manda de volta
para o login. O teste 12 do checklist confirma isso.

---

## 13. Qual vulnerabilidade a IA identificou durante a auditoria?

**Resposta:** Na auditoria dos 12 itens não apareceu falha explorável; passou
tudo. O que a IA apontou foram riscos menores, como erro de PHP aparecendo na
tela, seed que apaga dados, falta de HTTPS local e senhas de teste conhecidas.
Também achamos um ponto frágil: a listagem geral do admin ainda usava `query()`
com SQL fixo, e eu troquei por prepared statements. Na fase dos desafios apareceu
um bug na busca: eu usei o mesmo parâmetro `:busca` duas vezes, e o MySQL com
prepare nativo não aceita; separei em dois parâmetros.

---

## 14. Qual decisão sugerida pela IA você precisou revisar ou modificar?

**Resposta:** A IA tinha deixado a listagem geral do admin com `query()`,
dizendo que o SQL era fixo. Eu revisei e padronizei tudo com prepared statements,
inclusive com filtros e paginação, para não depender disso. Também ajustei o
bloqueio de login para não dizer se o e-mail existe e para registrar a tentativa
na auditoria.

---

## 15. Como você demonstraria que o controle de acesso funciona corretamente?

**Resposta:** Na prática: entro como Carlos, tento abrir o chamado da Mariana
pela URL e recebo 403; tento acessar `admin.php` e recebo 403; tento mudar o
status e o servidor recusa. Depois entro como Roberto e vejo todos os chamados.
Além disso, rodo `php tests/run.php` (34 testes) e tenho o checklist 12/12 e os
20 testes de integração registrados em `docs/TESTES.md`.
