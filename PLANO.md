# PLANO.md — BiblioFácil

Plano de implementação incremental (protótipo acadêmico) baseado no `PRODUCT.md`.  
**Estado atual:** apenas especificação; nenhuma funcionalidade implementada.  
**Regra desta etapa:** não implementar funcionalidades — este plano define o caminho e a estrutura.

## 1) Objetivo do MVP

Entregar o fluxo ponta a ponta, logado como bibliotecário:
1. Cadastrar aluno (com e-mail) e livro.
2. Emprestar livro ao aluno (prazo 14 dias).
3. Renovar empréstimo até 3 vezes (+7 dias cada).
4. Devolver após a data prevista.
5. Ver aluno bloqueado por 7 dias e impedido de novo empréstimo.

Tudo com mensagens claras ao operador.

## 2) Estrutura de arquivos proposta (simples, para iniciante)

> Proposta (não criar tudo de uma vez; criar conforme as tarefas). Mantém PHP simples, sem framework.

```text
controle/
  index.php                 # entrada: redireciona para login (ou dashboard se logado)
  login.php                 # F1 - formulário + autenticação
  logout.php                # F1 - encerra sessão
  dashboard.php             # menu simples após login
  livros.php                # F2 - cadastrar + listar/buscar livros
  alunos.php                # F2 - cadastrar + buscar aluno por matrícula
  emprestimos.php           # F3/F5 - registrar empréstimo + listar ativos + ação renovar
  devolver.php              # F4 - ação de devolução (POST) / confirmação

  config/
    db.example.php          # EXEMPLO de credenciais (versionado, sem segredo)
    db.php                  # conexão PDO real (LOCAL, não versionar)

  includes/
    auth.php                # exige sessão ativa; redireciona para login
    header.php              # layout topo/menu
    footer.php              # layout rodapé
    functions.php           # helpers: escape, flash, validação, datas

  sql/
    schema.sql              # criação do banco/tabelas
    seed.sql                # usuário bibliotecário inicial (exemplo)

  assets/
    css/
      style.css             # estilos básicos
    js/
      app.js                # UX mínima (confirmações)

  .gitignore
  PRODUCT.md                # especificação consolidada (fonte de verdade)
  PLANO.md
  AGENTS.md
  README.md                 # como rodar localmente (XAMPP)
```

**Notas de modelagem (a confirmar antes do F2/F3):**
- `usuarios` (id, nome, usuario, senha_hash).
- `alunos` (id, nome, matricula UNIQUE, email, bloqueado_ate DATE NULL).
- `livros` (id, titulo, autor, isbn NULL, status/disponivel).
- `emprestimos` (id, aluno_id, livro_id, data_emprestimo DATE, data_prevista DATE, data_devolucao DATE NULL, renovacoes INT DEFAULT 0).
- Bloqueio: ao devolver atrasado, `bloqueado_ate = max(bloqueado_ate_atual, data_devolucao + 7 dias)`.
- Decisões a fechar: ISBN obrigatório/único? permitir renovar empréstimo já vencido? permitir múltiplos empréstimos simultâneos por aluno? (recomendação: ISBN opcional; não renovar vencido; permitir múltiplos, mas bloquear se aluno estiver bloqueado).

## 3) Tarefas pequenas e verificáveis

### Fase 0 — Organização (Semana 1 / prep)
- [ ] **T0.1 Consolidar especificação**
  - Ação: criar `PRODUCT.md` unindo `deepseek_markdown_20261213_bfe286.md` e `deepseek_text_20261213_98af51.txt` (remover duplicidade da seção 4).
  - Verificação: `PRODUCT.md` existe e contém seções 1–8 completas; não há contradição de numeração.
- [ ] **T0.2 Criar `.gitignore`**
  - Ação: ignorar `config/db.php`, `.vscode/`, `.idea/`, `Thumbs.db`, `.DS_Store`, `*.local.php`.
  - Verificação: `git status` não lista `config/db.php` após criá-lo localmente.
- [ ] **T0.3 Criar estrutura de pastas vazia**
  - Ação: criar `config/`, `includes/`, `sql/`, `assets/css/`, `assets/js/`.
  - Verificação: pastas existem no repositório/ambiente local.
- [ ] **T0.4 Criar `config/db.example.php` (sem segredo)**
  - Ação: arquivo de exemplo com placeholders e instrução de copiar para `db.php`.
  - Verificação: arquivo versionado não contém credenciais reais; texto orienta copiar para `config/db.php`.

### Fase 1 — Banco e conexão (Semana 1)
- [ ] **T1.1 Escrever `sql/schema.sql`**
  - Ação: definir tabelas `usuarios`, `alunos`, `livros`, `emprestimos` com PKs/FKs, UNIQUE(matricula), campos de data e `renovacoes`.
  - Verificação: importar no phpMyAdmin/MySQL sem erro; tabelas criadas com colunas esperadas.
- [ ] **T1.2 Escrever `sql/seed.sql` (bibliotecário inicial)**
  - Ação: inserir 1 usuário bibliotecário com `senha_hash` gerado por `password_hash` (documentar a senha de exemplo no README/PLANO, ex.: `admin123` apenas para dev local).
  - Verificação: após importar, `SELECT * FROM usuarios;` retorna 1 registro; `password_verify` da senha de exemplo confere.
- [ ] **T1.3 Implementar `config/db.php` (PDO)**
  - Ação: conexão PDO com `ERRMODE_EXCEPTION`, `utf8mb4`, prepared statements habilitados.
  - Verificação: script de teste simples (`php -r` ou página temporária) conecta e executa `SELECT 1` sem erro; falha de credencial não expõe senha.
- [ ] **T1.4 Criar `README.md` mínimo de execução**
  - Ação: passos XAMPP (Apache+MySQL), criar banco, importar schema/seed, copiar db.example → db.php, acessar URL.
  - Verificação: um colega consegue subir o ambiente seguindo apenas o README.

### Fase 2 — F1 Login (Semana 2)
- [ ] **T2.1 Criar `includes/auth.php` (guarda de sessão)**
  - Ação: `session_start()` + verificação; se não logado, redireciona para `login.php`.
  - Verificação: acessar `dashboard.php` sem sessão redireciona para login.
- [ ] **T2.2 Criar `login.php` (form + autenticação)**
  - Ação: POST valida usuário/senha com `password_verify`; sucesso cria sessão e redireciona; falha mostra mensagem.
  - Verificação: credencial correta entra; incorreta mostra erro e não cria sessão.
- [ ] **T2.3 Criar `logout.php` e `dashboard.php`**
  - Ação: logout destrói sessão; dashboard mostra menu e só abre logado.
  - Verificação: clicar “Sair” encerra sessão; voltar por URL força login.
- [ ] **T2.4 Criar layout base (`includes/header.php`, `footer.php`, `assets/css/style.css`)**
  - Ação: estrutura HTML comum, navegação (Livros, Alunos, Empréstimos, Sair).
  - Verificação: páginas carregam com layout consistente; links funcionam.

### Fase 3 — F2 Livros e Alunos (Semana 2)
- [ ] **T3.1 Cadastro + listagem de livros (`livros.php`)**
  - Ação: formulário (título, autor, ISBN opcional); inserir via PDO; listar com status disponível/emprestado.
  - Verificação: cadastrar livro → aparece na lista como “disponível”; campos obrigatórios validados.
- [ ] **T3.2 Cadastro de alunos (`alunos.php`)**
  - Ação: formulário (nome, matrícula, e-mail obrigatório); validar e-mail e matrícula única (tratamento de duplicata).
  - Verificação: cadastro válido grava; e-mail vazio/inválido rejeitado; matrícula duplicada mostra mensagem.
- [ ] **T3.3 Consulta de aluno por matrícula**
  - Ação: busca exibe nome, e-mail, status de bloqueio (bloqueado até / livre) ou “não encontrado”.
  - Verificação: matrícula existente retorna dados; inexistente mostra “não encontrado”.

### Fase 4 — F3 Empréstimo (Semana 3)
- [ ] **T4.1 Fluxo de empréstimo (`emprestimos.php`)**
  - Ação: informar matrícula → mostrar aluno → escolher livro disponível → confirmar.
  - Verificação: fluxo completo registra empréstimo sem erro.
- [ ] **T4.2 Regras do empréstimo (servidor, com transação)**
  - Ação: checar bloqueio (`bloqueado_ate >= hoje`), checar disponibilidade do livro; gravar `data_emprestimo=hoje`, `data_prevista=hoje+14`, marcar livro indisponível.
  - Verificação: aluno bloqueado é impedido (mostra data); livro indisponível não aparece/não empresta; registro correto no banco.
- [ ] **T4.3 Listagem de empréstimos ativos**
  - Ação: listar empréstimos sem devolução com aluno, livro, data prevista, renovações.
  - Verificação: empréstimo recém-criado aparece na lista de ativos.

### Fase 5 — F4 Devolução (Semana 4)
- [ ] **T5.1 Ação de devolver (`devolver.php` ou POST em `emprestimos.php`)**
  - Ação: receber id do empréstimo ativo; em transação, gravar `data_devolucao=hoje`, liberar livro.
  - Verificação: devolver ativo grava data e livro volta a “disponível”.
- [ ] **T5.2 Aplicar penalidade por atraso**
  - Ação: se `hoje > data_prevista`, calcular `novo_bloqueio = data_devolucao + 7` e aplicar `bloqueado_ate = max(atual, novo_bloqueio)`.
  - Verificação: devolução no prazo não bloqueia; devolução atrasada bloqueia 7 dias a partir da devolução (visível na ficha do aluno).
- [ ] **T5.3 Proteções de devolução**
  - Ação: impedir devolução de empréstimo já devolvido; tratar id inválido.
  - Verificação: segunda tentativa não altera dados e mostra mensagem; ativo some da lista de ativos.

### Fase 6 — F5 Renovação (Semana 5)
- [ ] **T6.1 Ação de renovar (POST)**
  - Ação: em transação, validar empréstimo ativo e `renovacoes < 3`; somar +7 dias à `data_prevista`; incrementar `renovacoes`.
  - Verificação: data prevista aumenta 7 dias e contador +1; nova data aparece na lista.
- [ ] **T6.2 Limites e bloqueios da renovação**
  - Ação: esconder/bloquear ação quando `renovacoes >= 3`; rejeitar renovação de devolvido.
  - Verificação: após 3 renovações não renova mais; empréstimo devolvido não renova; máximo observável 35 dias.

### Fase 7 — Polimento e aceite (Semana 5-6)
- [ ] **T7.1 Mensagens e UX mínima**
  - Ação: mensagens de sucesso/erro (flash), confirmações JS para devolver/renovar, formatação de datas pt-BR.
  - Verificação: operador entende o resultado de cada ação; sem mensagens técnicas cruas.
- [ ] **T7.2 Dados de exemplo para demo**
  - Ação: script/instruções para ter 1 bibliotecário, alguns alunos e livros.
  - Verificação: ambiente de apresentação pronto em < 5 minutos.
- [ ] **T7.3 Rodar checklist de aceite (PRODUCT.md seção 7)**
  - Ação: executar o fluxo completo e os casos de borda do `AGENTS.md`.
  - Verificação: todos os itens OK, com evidência anotada.

## 4) Definição de pronto (por tarefa/feature)

Uma tarefa só é “pronta” quando:
- código segue `AGENTS.md` (PDO/prepared, validação server-side, sem segredo commitado);
- critério de verificação da tarefa passou;
- casos de erro relevantes mostram mensagem clara;
- mudança commitada com mensagem descritiva.

## 5) Riscos e decisões em aberto

- **Bootstrap admin (F1):** definido por `sql/seed.sql` com senha de exemplo local.
- **ISBN:** tratar como opcional no MVP (a menos que o PRODUCT seja atualizado).
- **Renovar empréstimo vencido:** decisão recomendada = **bloquear** renovação se atrasado (confirmar); spec atual é omisso.
- **Múltiplos empréstimos por aluno:** permitido, desde que não bloqueado (confirmar).
- **Atomicidade:** toda operação de empréstimo/devolução/renovação deve usar transação.
- **Spec fragmentado:** consolidar em `PRODUCT.md` (T0.1) antes de codar.
