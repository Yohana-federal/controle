## 1. Visão do produto

Sistema web de empréstimo de livros para alunos de uma universidade federal,
operado exclusivamente por um funcionário/bibliotecário. O objetivo do
projeto é ser um **protótipo funcional para apresentação em curso**, com
escopo pequeno o suficiente para um estudante iniciante desenvolver ao
longo da disciplina.

- **Operador:** bibliotecário (único perfil de usuário do sistema).
- **Contexto:** protótipo acadêmico, rodando localmente.
- **Stack:** PHP + MySQL + HTML/CSS + JavaScript.
- **Não há:** multas em dinheiro, reservas/fila, login de aluno,
  integração com sistemas da universidade, notificações por e-mail.

---

## 2. Regras de negócio

| Regra | Valor |
|---|---|
| Prazo padrão de empréstimo | 14 dias |
| Renovação | +7 dias por vez, até 3 vezes por empréstimo |
| Prazo máximo com renovações | 14 + (3 × 7) = 35 dias |
| Penalidade por atraso | 7 dias de bloqueio, contados a partir da data da devolução atrasada |
| Bloqueio acumulado | Mantém o maior bloqueio vigente |
| Reserva | Não existe — livro indisponível/não listado não é emprestável |
| Multa em dinheiro | Não existe — penalidade é bloqueio de novos empréstimos |
| Histórico | Somente leitura, acessível apenas pelo bibliotecário |
| Login | Somente bibliotecário, via sessão PHP |
| Cadastro de aluno | Feito apenas pelo bibliotecário; matrícula + e-mail obrigatório |
| Exclusão de empréstimo | Não existe — histórico é imutável |

---

## 3. Funcionalidades essenciais do MVP

O MVP é composto por **5 funcionalidades**, todas essenciais para demonstrar
o ciclo completo empréstimo → renovação → devolução → penalidade.

### F1. Login do bibliotecário

**História de usuário:** Como bibliotecário, quero entrar no sistema com
usuário e senha para que só eu acesse as operações de empréstimo e histórico.

**Critérios de aceitação (observáveis):**
- Sem sessão ativa, qualquer URL interna redireciona para a tela de login.
- Credenciais corretas criam sessão e levam ao dashboard.
- Credenciais incorretas exibem mensagem de erro e não criam sessão.
- "Sair" encerra a sessão e volta ao login; URL interna após sair
  redireciona para login.

**Depende de:** nada (é a base).

---

### F2. Cadastro e consulta de livros e alunos

**História de usuário:** Como bibliotecário, quero cadastrar livros
(título, autor, ISBN) e alunos (nome, matrícula, e-mail obrigatório) e
consultá-los para poder registrar empréstimos.

**Critérios de aceitação (observáveis):**
- Cadastrar livro com título e autor grava e aparece na listagem como
  **disponível**.
- Cadastrar aluno com nome, matrícula e e-mail grava; e-mail vazio ou
  inválido é rejeitado com mensagem.
- Matrícula duplicada é rejeitada com mensagem.
- Busca por matrícula retorna o aluno (nome, e-mail, status de bloqueio)
  ou "não encontrado".
- Listagem de livros mostra disponibilidade (disponível/emprestado).

**Depende de:** F1.

---

### F3. Registrar empréstimo com bloqueio por penalidade

**História de usuário:** Como bibliotecário, quero registrar um empréstimo
informando a matrícula do aluno e um livro disponível, com prazo padrão de
14 dias, para controlar a saída do livro.

**Critérios de aceitação (observáveis):**
- Fluxo: digitar matrícula → sistema mostra o aluno → escolher livro
  **disponível** → confirmar.
- Ao confirmar: grava data de empréstimo = hoje, data prevista =
  hoje + 14 dias; livro passa a **indisponível**.
- Livro indisponível não aparece como opção; tentativa de emprestar livro
  indisponível é bloqueada com mensagem.
- Aluno com bloqueio vigente (`bloqueado_ate >= hoje`) tem o empréstimo
  **impedido**, com mensagem e data de liberação.
- Empréstimo registrado aparece na lista de ativos.

**Depende de:** F1, F2.

---

### F4. Registrar devolução com aplicação de penalidade

**História de usuário:** Como bibliotecário, quero registrar a devolução de
um empréstimo ativo para liberar o livro e aplicar bloqueio de 7 dias
quando houver atraso.

**Critérios de aceitação (observáveis):**
- Devolver empréstimo ativo grava data de devolução = hoje e livro volta a
  **disponível**.
- Se devolução ocorrer **até** a data prevista: aluno **não** fica bloqueado.
- Se devolução ocorrer **após** a data prevista: aluno fica bloqueado por
  7 dias a partir da data da devolução (visível na ficha do aluno).
- Empréstimo devolvido sai da lista de ativos e aparece no histórico como
  devolvido.
- Não é possível devolver duas vezes o mesmo empréstimo.

**Depende de:** F1, F2, F3.

---

### F5. Renovar empréstimo ativo

**História de usuário:** Como bibliotecário, quero renovar um empréstimo
ativo em +7 dias, até 3 vezes, para estender o prazo do aluno.

**Critérios de aceitação (observáveis):**
- Renovar empréstimo ativo soma 7 dias à data prevista e incrementa o
  contador de renovações.
- Empréstimo com 3 renovações não exibe mais a ação de renovar (ou a ação
  é bloqueada com mensagem).
- Empréstimo já devolvido não pode ser renovado.
- Após renovar, a nova data prevista aparece na lista de ativos.
- Com 3 renovações, o prazo máximo observável é 14 + 21 = 35 dias.

**Depende de:** F1, F2, F3.

---

## 4. Dependências entre funcionalidades

- **F1** é pré-requisito de todas.
- **F2** é pré-requisito de **F3**.
- **F3** é pré-requisito de **F4** e **F5**.
- **F4** e **F5** são independentes entre si.
- Nenhuma funcionalidade essencial depende de funcionalidade futura.

---

## 5. Funcionalidades futuras (fora do MVP)

| Funcionalidade | Por que fica para depois |
|---|---|
| Histórico por aluno/livro (somente leitura) | Útil, mas não é necessário para demonstrar o ciclo empréstimo→devolução→renovação no protótipo. |
| Tela de atrasados com dias de atraso | O bloqueio (F4) já cobre a consequência do atraso; a listagem é conveniência. |
| Edição/exclusão de livros e alunos | MVP já cadastra e consulta; edição é melhoria. |
| Busca/filtros avançados em livros | Listagem simples basta para a apresentação. |
| Dashboard com métricas | Cosmético para o protótipo. |
| Notificações por e-mail | Exige infraestrutura externa; fora do escopo local. |
| Multas em dinheiro | Decisão já confirmada: não haverá. |
| Reserva/fila | Decisão já confirmada: não haverá. |
| Login de aluno | Decisão já confirmada: só bibliotecário. |

> **Nota:** histórico e tela de atrasados estavam no escopo conversado, mas
> para um MVP de apresentação o ciclo completo (F3→F4→F5) já demonstra o
> valor. Se sobrar tempo, o histórico entra como **F6 opcional** — não é
> dependência de nada e nada depende dele.

---

## 6. Ordem sugerida de construção (ao longo do curso)

| Semana | Entrega |
|---|---|
| 1 | Banco criado + estrutura de pastas + conexão PDO |
| 2 | **F1** (login) + **F2** (livros e alunos) |
| 3 | **F3** (empréstimo com bloqueio) |
| 4 | **F4** (devolução com penalidade) |
| 5 | **F5** (renovação com limite) + polimento (JS/layout) |
| 6 | Testes manuais + dados de exemplo + apresentação |

---

## 7. Critério de "MVP pronto" para a apresentação

O MVP é considerado pronto quando, logado como bibliotecário, é possível:

1. Cadastrar um aluno (com e-mail) e um livro.
2. Emprestar o livro ao aluno (prazo de 14 dias).
3. Renovar o empréstimo até 3 vezes (+7 dias cada).
4. Devolver o livro após a data prevista.
5. Observar o aluno bloqueado por 7 dias e impedido de pegar novo livro.

Tudo isso sem erro e com mensagens claras ao operador.

---

## 8. Fora de escopo (explícito)

- Multas em dinheiro.
- Reservas ou filas de espera.
- Login ou autocadastro de alunos.
- Integração com sistemas da universidade.
- Notificações por e-mail.
- Edição/exclusão de empréstimos (histórico imutável).
- Relatórios analíticos ou dashboard.

