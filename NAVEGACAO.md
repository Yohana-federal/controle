# NAVEGACAO.md — BiblioFácil (MVP)

Documento de navegação do MVP, baseado em `PRODUCT.md`.  
Escopo: apenas as telas necessárias para o fluxo **F1–F5** (sem funcionalidades futuras).

## 1. Mapa de telas (MVP)

| # | Tela | Rota/arquivo sugerido | Autenticação | Objetivo |
|---|---|---|---|---|
| 1 | Login | `login.php` | Pública (somente deslogado) | Entrar como bibliotecário |
| 2 | Painel | `dashboard.php` | Protegida | Ponto de partida e acesso rápido às operações |
| 3 | Livros | `livros.php` | Protegida | Cadastrar e consultar livros/disponibilidade |
| 4 | Alunos | `alunos.php` | Protegida | Cadastrar e consultar aluno por matrícula |
| 5 | Empréstimos | `emprestimos.php` | Protegida | Registrar empréstimo, ver ativos, renovar e devolver |
| — | Sair | `logout.php` | Protegida | Encerrar sessão |

> **Observação (F4):** o critério “aparece no histórico como devolvido” é atendido por uma aba/filtro **“Devolvidos”** dentro da tela de Empréstimos (somente leitura, escopo mínimo). Não é um módulo de histórico completo (isso fica fora do MVP).

## 2. Navegação global

- **Sem sessão ativa:** qualquer URL interna redireciona para `login.php`.
- **Com sessão ativa:** abrir `login.php` redireciona para `dashboard.php` (evita relogar sem necessidade).
- **Menu fixo (topo)** em todas as telas protegidas: `Painel | Livros | Alunos | Empréstimos | Sair (nome do usuário)`.
- **Breadcrumb/título da página** abaixo do menu (ex.: “Empréstimos > Novo empréstimo”).
- **Mensagens de feedback** aparecem logo abaixo do título (área de alerta), com cor/ícone simples:
  - sucesso (verde), erro (vermelho), aviso (amarelo), informação (azul).
- **Ações destrutivas/irreversíveis** (devolver) pedem confirmação (`confirm()` JS ou diálogo simples). A validação real ocorre no servidor.

## 3. Fluxo principal (MVP ponta a ponta)

```text
[Login]
  -> (credenciais OK) -> [Painel]
                          -> [Alunos] cadastrar aluno (com e-mail)
                          -> [Livros] cadastrar livro
                          -> [Empréstimos] Novo empréstimo
                               1. informar matrícula
                               2. sistema mostra aluno (ou bloqueio)
                               3. escolher livro disponível
                               4. confirmar -> empréstimo ativo (14 dias)
                          -> [Empréstimos] lista Ativos
                               -> Renovar (+7 dias, até 3x)
                          -> [Empréstimos] lista Ativos
                               -> Devolver (hoje)
                                  - no prazo: sem bloqueio
                                  - após prazo: bloqueio 7 dias
                          -> [Alunos] consultar matrícula
                               -> vê "Bloqueado até DD/MM/AAAA"
                          -> [Empréstimos] tentar novo empréstimo
                               -> impedido com mensagem de bloqueio
[Qualquer tela protegida] -> Sair -> [Login]
```

## 4. Detalhe por tela

### 4.1 Login (`login.php`) — F1

**Objetivo:** autenticar o bibliotecário.

**Campos (formulário POST):**
- `Usuário` (texto, obrigatório).
- `Senha` (password, obrigatório).

**Botões/ações:**
- `Entrar` (submit).
- (sem links internos protegidos).

**Mensagens:**
- Erro: “Usuário ou senha inválidos.” (genérica; não informar qual campo errou por segurança).
- Erro: “Preencha usuário e senha.” (validação de campo vazio).
- Aviso (ao ser redirecionado): “Faça login para continuar.” (opcional).
- Sucesso de logout (vindo de `logout.php`): “Sessão encerrada com sucesso.”

**Estados:**
- **Carregamento:** botão `Entrar` muda para “Entrando...” e fica desabilitado durante o envio (UX JS); o servidor processa normalmente.
- **Vazio:** campos em branco ao abrir; sem lista.
- **Sucesso:** redireciona para `dashboard.php` (não permanece no login).
- **Erro:** permanece no login, preserva o campo `Usuário` preenchido (nunca repopular senha), exibe alerta de erro.

**Regras de acesso:**
- Sem sessão: exibe formulário.
- Com sessão: redireciona para `dashboard.php`.

---

### 4.2 Painel (`dashboard.php`) — base/F1

**Objetivo:** orientar o bibliotecário para as ações do MVP.

**Campos:** nenhum (tela informativa).

**Botões/ações (cartões/link):**
- `Cadastrar/consultar livros` -> `livros.php`.
- `Cadastrar/consultar alunos` -> `alunos.php`.
- `Registrar empréstimo / ver ativos` -> `emprestimos.php`.
- `Sair` -> `logout.php`.

**Mensagens:**
- Informação: “Bem-vindo, <nome>.” 
- Sucesso (flash): exibe mensagens vindas de ações concluídas (ex.: “Empréstimo registrado com sucesso.”) quando redirecionado ao painel.

**Estados:**
- **Carregamento:** página simples, sem dados externos; carregamento normal do navegador.
- **Vazio:** não se aplica (sempre mostra os cartões).
- **Sucesso:** conteúdo exibido com menu.
- **Erro:** se sessão inválida/expirada, redireciona para login com aviso.

**Conteúdo mínimo (resumo útil):**
- Contadores simples (opcional, se barato de implementar): livros disponíveis, empréstimos ativos, alunos bloqueados hoje. Se não implementado, omitir sem prejuízo do MVP.

---

### 4.3 Livros (`livros.php`) — F2

**Objetivo:** cadastrar livros e consultar disponibilidade.

**Campos — formulário “Cadastrar livro” (POST):**
- `Título` (texto, obrigatório).
- `Autor` (texto, obrigatório).
- `ISBN` (texto, opcional; se preenchido, validar formato básico).

**Botões/ações:**
- `Cadastrar livro` (submit).
- `Limpar` (reset do formulário).
- `Buscar` (filtro da listagem, GET) — campo de busca por título/autor/ISBN.
- `Limpar busca`.

**Mensagens:**
- Sucesso: “Livro cadastrado com sucesso.”
- Erro: “Informe o título.” / “Informe o autor.”
- Erro: “Não foi possível cadastrar o livro. Tente novamente.” (falha genérica).
- Info na busca: “Exibindo resultados para: <termo>”.

**Listagem (tabela):**
- Colunas: Título, Autor, ISBN, Status (`Disponível` / `Emprestado`).
- Ordenação padrão: mais recentes primeiro (ou alfabética por título).

**Estados:**
- **Carregamento:** ao submeter cadastro, botão desabilitado/“Salvando...”; ao buscar, indicador simples “Carregando...”.
- **Lista vazia:** “Nenhum livro cadastrado. Cadastre o primeiro livro acima.”
- **Busca vazia:** “Nenhum livro encontrado para ‘<termo>’.” com ação `Limpar busca`.
- **Sucesso:** alerta de sucesso + formulário limpo + lista atualizada.
- **Erro de validação:** destaca campos inválidos, preserva valores digitados, mostra mensagem específica.
- **Erro de sistema:** alerta genérico; não perder dados digitados.

---

### 4.4 Alunos (`alunos.php`) — F2

**Objetivo:** cadastrar alunos e consultar situação por matrícula.

**Campos — formulário “Cadastrar aluno” (POST):**
- `Nome` (texto, obrigatório).
- `Matrícula` (texto, obrigatório, única).
- `E-mail` (e-mail, obrigatório, formato válido).

**Campos — “Consultar aluno” (GET):**
- `Matrícula` (texto, obrigatório para busca).

**Botões/ações:**
- `Cadastrar aluno` (submit).
- `Buscar` (submit da consulta).
- `Limpar`.

**Mensagens:**
- Sucesso: “Aluno cadastrado com sucesso.”
- Erro: “Informe o nome.” / “Informe a matrícula.” / “Informe um e-mail válido.”
- Erro: “Já existe um aluno com esta matrícula.”
- Busca sem resultado: “Aluno não encontrado para a matrícula informada.”
- Busca com resultado (bloqueado): “Aluno com bloqueio ativo até DD/MM/AAAA. Não pode realizar novos empréstimos até esta data.”
- Busca com resultado (livre): “Aluno sem bloqueio ativo.”

**Resultado da consulta (cartão):**
- Nome, Matrícula, E-mail, Status: `Livre` ou `Bloqueado até DD/MM/AAAA`.

**Estados:**
- **Carregamento:** “Salvando...” no cadastro; “Buscando...” na consulta.
- **Vazio (consulta):** nenhum resultado exibido até buscar; texto de apoio “Digite a matrícula para consultar.”
- **Vazio (cadastro):** formulário limpo.
- **Sucesso:** alerta + dados do aluno cadastrado/consultado exibidos.
- **Erro de validação/negócio:** mensagem específica; preserva campos.
- **Erro de sistema:** mensagem genérica, sem expor detalhe técnico.

---

### 4.5 Empréstimos (`emprestimos.php`) — F3, F4, F5

**Objetivo:** registrar empréstimos, renovar e devolver.

Esta tela concentra o ciclo do MVP. Organizada em blocos/abas:
- **Aba/Seção A: Novo empréstimo** (F3)
- **Aba/Seção B: Empréstimos ativos** (F3/F4/F5)
- **Aba/Seção C: Devolvidos (histórico mínimo)** (F4 - leitura)

#### A) Novo empréstimo (F3)

**Fluxo em 2 passos (na mesma tela):**

**Passo 1 — Identificar aluno (GET ou POST de busca):**
- Campo: `Matrícula do aluno` (obrigatório).
- Botão: `Buscar aluno`.
- Resultado: cartão do aluno (nome, matrícula, e-mail, status de bloqueio).

**Passo 2 — Escolher livro e confirmar (POST):**
- Campo: `Livro` (select/lista apenas de livros **disponíveis**; obrigatório).
- Campo oculto: `aluno_id`.
- Botão: `Confirmar empréstimo`.
- Botão: `Cancelar` (limpa seleção/volta ao passo 1).

**Mensagens:**
- Sucesso: “Empréstimo registrado com sucesso. Devolução prevista: DD/MM/AAAA (14 dias).”
- Erro: “Aluno não encontrado.”
- Erro/bloqueio: “Empréstimo impedido: aluno bloqueado até DD/MM/AAAA.”
- Erro: “Selecione um livro disponível.”
- Erro: “Este livro não está disponível para empréstimo.” (concorrência/estado desatualizado).
- Erro: “Não foi possível registrar o empréstimo. Tente novamente.”
- Aviso: “Nenhum livro disponível no momento.” (desabilita confirmação).

**Estados:**
- **Carregamento:** “Buscando aluno...”; “Registrando empréstimo...” com botão desabilitado.
- **Vazio:** sem aluno selecionado; select de livros vazio mostra aviso.
- **Sucesso:** mensagem + empréstimo aparece na lista de ativos; formulário reinicia.
- **Erro:** mantém aluno selecionado quando possível; recarrega lista de livros disponíveis.

#### B) Empréstimos ativos (F3/F4/F5)

**Listagem (tabela):**
- Colunas: Aluno (nome/matrícula), Livro (título), Emprestado em, Prevista, Renovações (`0/3`...`3/3`), Status (`No prazo` / `Atrasado`), Ações.
- Ordenação: mais antigos/mais urgentes primeiro (prevista ascendente).

**Ações por linha:**
- `Renovar (+7 dias)` (POST) — visível apenas se ativo e `renovacoes < 3`.
- `Devolver` (POST) — visível se ativo; pede confirmação.

**Mensagens:**
- Sucesso renovação: “Empréstimo renovado. Nova data prevista: DD/MM/AAAA (renovação X/3).”
- Erro renovação: “Não é possível renovar: limite de 3 renovações atingido.”
- Erro renovação: “Não é possível renovar um empréstimo já devolvido.”
- Sucesso devolução no prazo: “Devolução registrada com sucesso. Livro disponível.”
- Sucesso devolução atrasada: “Devolução registrada com atraso. Aluno bloqueado até DD/MM/AAAA.”
- Erro devolução: “Este empréstimo já foi devolvido.”
- Erro genérico: “Não foi possível concluir a operação. Atualize a página e tente novamente.”

**Estados:**
- **Carregamento:** ao clicar ação, botão da linha mostra “Processando...” e desabilita (evita duplo clique).
- **Lista vazia:** “Nenhum empréstimo ativo no momento.”
- **Sucesso:** linha sai/atualiza na lista; alerta de sucesso exibido.
- **Erro:** alerta de erro; lista recarregada com estado real do banco.

#### C) Devolvidos (histórico mínimo, somente leitura)

**Listagem (tabela):**
- Colunas: Aluno, Livro, Emprestado em, Prevista, Devolvido em, Renovações, Resultado (`No prazo` / `Com atraso`).
- Sem ações de edição/exclusão.

**Mensagens/estados:**
- **Carregamento:** “Carregando histórico...”
- **Lista vazia:** “Nenhum empréstimo devolvido ainda.”
- **Erro:** “Não foi possível carregar os devolvidos.”
- **Sucesso:** tabela exibida.

---

### 4.6 Sair (`logout.php`) — F1

**Objetivo:** encerrar a sessão.

**Comportamento:**
- Ação GET/POST (simples): destrói sessão e redireciona para `login.php?msg=logout`.
- Sem tela própria (apenas redirecionamento).

**Mensagens:**
- Sucesso (exibida no login): “Sessão encerrada com sucesso.”

**Estados de erro:**
- Se não houver sessão, apenas redireciona para login.

## 5. Comportamentos transversais

- **Confirmação antes de devolver:** “Confirmar devolução do livro ‘<título>’ para <aluno>? Esta ação não pode ser desfeita.”
- **Duplo envio:** botões de submit desabilitados após clique; operações críticas (empréstimo/devolução/renovação) devem ser idempotentes no servidor (checar estado antes de gravar).
- **Datas exibidas:** formato `DD/MM/AAAA` para o operador; no banco `YYYY-MM-DD`.
- **Mensagens de bloqueio:** sempre incluir a data de liberação (`bloqueado_ate`).
- **Erros técnicos:** nunca mostrar stack trace/erro PDO; registrar detalhe no log do servidor e mostrar mensagem genérica.
- **Acessibilidade mínima:** labels vinculados aos inputs, foco visível, mensagens com contraste adequado, botões com texto claro.
- **Responsividade:** layout de 1 coluna no celular; tabelas com rolagem horizontal em telas pequenas.
