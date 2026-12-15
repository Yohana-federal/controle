# DESIGN.md — BiblioFácil (MVP)

Documento de design do MVP, baseado em `NAVEGACAO.md` e `PRODUCT.md`.  
Objetivo: definir um desenho visual simples, consistente e acessível para as telas do fluxo F1–F5, adequado a **computador**, **celular** e **pessoas com baixa visão**.

## 1. Base e escopo

- **Fonte de navegação:** `NAVEGACAO.md` (telas, campos, ações, mensagens e estados).
- **Fonte de produto/regras:** `PRODUCT.md` (prazo 14 dias, renovação +7 até 3x, bloqueio 7 dias por atraso, mantém maior bloqueio vigente).
- **Escopo do design:** apenas MVP (F1–F5). Sem funcionalidades futuras (reservas, multas, login de aluno, histórico avançado, dashboard analítico etc.).
- **Implementação prevista (quando houver):** HTML/CSS/JS simples, sem framework, compatível com XAMPP/PHP.

## 2. Artefatos já construídos

### Documentação
- `PRODUCT.md` — especificação consolidada do MVP.
- `PLANO.md` — plano de implementação incremental.
- `AGENTS.md` — guia de convenções/restrições.
- `NAVEGACAO.md` — mapa de telas, fluxo principal, detalhes por tela e comportamentos transversais.
- `DESIGN.md` — este documento.

### Wireframes (representação visual por tela)
Arquivos em `wireframe/` (SVG, texto), separados por tela/aba, cada um com visão **desktop + celular + baixa visão**:

| Arquivo | Tela/parte | Referência |
|---|---|---|
| `wireframe/01-login.svg` | Login | F1 / `login.php` |
| `wireframe/02-painel.svg` | Painel | Base/F1 / `dashboard.php` |
| `wireframe/03-livros.svg` | Livros | F2 / `livros.php` |
| `wireframe/04-alunos.svg` | Alunos | F2 / `alunos.php` |
| `wireframe/05a-emprestimos-novo.svg` | Empréstimos — aba Novo empréstimo | F3 / `emprestimos.php` |
| `wireframe/05b-emprestimos-ativos.svg` | Empréstimos — aba Ativos | F3/F4/F5 / `emprestimos.php` |
| `wireframe/05c-emprestimos-devolvidos.svg` | Empréstimos — aba Devolvidos (somente leitura) | F4 / `emprestimos.php` |
| `wireframe/06-sair.svg` | Sair (fluxo) | F1 / `logout.php` |

**Como visualizar:** abrir os arquivos `.svg` no navegador (ex.: `http://localhost/controle/wireframe/01-login.svg` com Apache/XAMPP).

## 3. Princípios de design

- **Clareza acima de estética:** uma ação principal óbvia por tela/bloco.
- **Consistência:** mesmos padrões de topo, formulário, alertas, botões, tabelas e status.
- **Mobile-first:** funciona em tela pequena; no desktop aproveita largura.
- **Acessível por padrão:** labels visíveis, contraste alto, foco visível, alvos de toque grandes, status por texto.
- **Feedback explícito:** toda ação mostra carregamento, sucesso, erro ou vazio.
- **Baixo custo de implementação:** CSS simples, sem dependências externas, sem componentes complexos.

## 4. Layout base

### 4.1 Estrutura (telas protegidas)

```text
+------------------------------------------------------+
| TOPO: BiblioFácil                 Operador | Sair     |
| MENU: Painel | Livros | Alunos | Empréstimos         |
+------------------------------------------------------+
| CONTEÚDO (máx. 1100px, centralizado)                 |
| Título da página                                     |
| Subtexto/contexto                                    |
| [Alerta sucesso/erro/aviso/info]                     |
| [Card / formulário / tabela / resultado]             |
+------------------------------------------------------+
| Rodapé: BiblioFácil — Protótipo acadêmico            |
+------------------------------------------------------+
```

### 4.2 Layout do Login
- Card centralizado (largura máx. 420px).
- Sem menu interno protegido.
- Mensagens acima dos campos.

### 4.3 Navegação global (conforme NAVEGACAO)
- **Sem sessão:** qualquer URL interna redireciona para `login.php`.
- **Com sessão:** `login.php` redireciona para `dashboard.php`.
- **Menu fixo (protegidas):** `Painel | Livros | Alunos | Empréstimos | Sair (nome do usuário)`.
- **Título da página** abaixo do menu.
- **Alertas** abaixo do título.
- **Devolução:** ação irreversível no contexto do sistema; exige confirmação.

## 5. Identidade visual

### 5.1 Paleta

| Uso | Cor | Hex |
|---|---|---|
| Primária (ação principal) | Azul | `#1F5EFF` |
| Primária hover | Azul escuro | `#1749C6` |
| Fundo da página | Cinza claro | `#F5F7FB` |
| Superfície/card | Branco | `#FFFFFF` |
| Texto principal | Grafite | `#1F2937` |
| Texto secundário | Cinza | `#6B7280` |
| Borda | Cinza claro | `#DDE3EE` |
| Sucesso | Verde | `#1E8E5A` / fundo `#EAF7F1` |
| Erro | Vermelho | `#C0392B` / fundo `#FDECEC` |
| Aviso/bloqueio | Âmbar | `#B7791F` / fundo `#FFF8E6` |
| Informação | Azul | `#1F5EFF` / fundo `#EEF3FF` |

Paleta sóbria, sem gradientes/efeitos pesados.

### 5.2 Tipografia

- **Fonte:** `-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif`
- **Tamanhos padrão (desktop):** H1 24–26px; H2/card 18px; texto 16px; label/auxiliar 14px.
- **Linha:** 1.4–1.5.
- **Baixa visão:** texto >= 16–18px, títulos >= 22–26px, labels explícitas.

### 5.3 Espaçamento e forma

- Base: 8px (múltiplos 8/16/24/32).
- Raio: 8px (inputs, botões, cards, alertas).
- Borda: 1px sólida suave.
- Sombra: leve em cards (`0 1px 3px rgba(0,0,0,0.08)`).
- Conteúdo: largura máxima `1100px`; padding lateral 16px.

## 6. Componentes

### 6.1 Topo e menu
- Topo branco com borda inferior.
- Esquerda: marca `BiblioFácil`. Direita: nome do bibliotecário + `Sair`.
- Menu com item ativo destacado (cor primária + fundo/borda inferior).
- Mobile: menu quebra em linhas; alvos de toque confortáveis.

### 6.2 Botões
- **Primário (azul):** Entrar, Cadastrar, Buscar, Confirmar empréstimo.
- **Secundário (borda cinza):** Limpar, Cancelar, Limpar busca.
- **Ação sensível (borda/texto vermelho):** Devolver.
- **Estados:** hover escurece; focus com contorno visível; disabled/loading com opacidade e texto de processo (`Entrando...`, `Salvando...`, `Buscando...`, `Registrando...`, `Processando...`).
- **Altura mínima:** 44px (padrão) / 48px (baixa visão).

### 6.3 Campos de formulário
- Label acima do campo (sempre visível; placeholder não substitui label).
- Indicação de obrigatório com `*`.
- Input com borda cinza, fundo branco, padding 10–12px.
- Erro: borda vermelha + mensagem abaixo do campo + alerta no topo.
- Preservar valores digitados após erro (exceto senha).
- Mobile: largura 100%.

### 6.4 Alertas
- Área fixa abaixo do título.
- Tipos: sucesso (verde), erro (vermelho), aviso (âmbar), info (azul).
- Mensagens específicas em pt-BR.
- Bloqueio sempre inclui data: `Bloqueado até DD/MM/AAAA`.

### 6.5 Tabelas e listas
- Tabela com cabeçalho, linhas legíveis, bordas suaves.
- Status com badge + texto:
  - Verde: `Disponível`, `Livre`, `No prazo`
  - Azul/cinza: `Emprestado`, `Ativo`
  - Âmbar/vermelho: `Atrasado`, `Com atraso`, `Bloqueado`
- Mobile: rolagem horizontal (`overflow-x`) ou cartões empilhados (especialmente em Empréstimos).
- Lista vazia: mensagem dentro do card + próxima ação.

### 6.6 Cards
- Usados para formulários, consultas, resultados, atalhos do painel e blocos de empréstimo.
- Fundo branco, borda, raio 8px, padding 16–24px.

### 6.7 Abas/seções (Empréstimos)
- Abas: `Novo empréstimo | Ativos | Devolvidos`.
- Implementação simples possível por links `?aba=...`.
- Aba ativa com destaque visual e indicador claro.

### 6.8 Confirmação
- Devolução usa confirmação (modal simples ou `confirm()`):
  - “Confirmar devolução do livro ‘<título>’ para <aluno>? Esta ação não pode ser desfeita.”

## 7. Design por tela

### 7.1 Login (`login.php`) — F1
- **Campos:** Usuário*, Senha*.
- **Ação:** Entrar.
- **Mensagens:** credenciais inválidas; campos vazios; sessão encerrada; faça login para continuar.
- **Estados:** vazio, carregando (`Entrando...`), erro (preserva usuário), sucesso (redireciona ao painel).
- **Wireframe:** `wireframe/01-login.svg`.

### 7.2 Painel (`dashboard.php`) — F1
- **Conteúdo:** boas-vindas + 3 cards de atalho (Livros, Alunos, Empréstimos).
- **Mensagens:** flash de sucesso (ex.: empréstimo registrado).
- **Estados:** carregado, resumo opcional carregando, sessão inválida (redireciona).
- **Wireframe:** `wireframe/02-painel.svg`.

### 7.3 Livros (`livros.php`) — F2
- **Formulário:** Título*, Autor*, ISBN (opcional).
- **Ações:** Cadastrar livro, Limpar, Buscar, Limpar busca.
- **Lista:** Título, Autor, ISBN, Status (Disponível/Emprestado).
- **Mensagens:** sucesso de cadastro; erros de validação; erro genérico; busca sem resultado.
- **Estados:** carregando (salvar/buscar), lista vazia, busca vazia, sucesso, erro.
- **Wireframe:** `wireframe/03-livros.svg`.

### 7.4 Alunos (`alunos.php`) — F2
- **Cadastro:** Nome*, Matrícula*, E-mail*.
- **Consulta:** Matrícula + Buscar.
- **Resultado:** cartão com Nome, Matrícula, E-mail, Status (Livre/Bloqueado até DD/MM/AAAA).
- **Mensagens:** cadastro sucesso; validação; matrícula duplicada; não encontrado; bloqueado/livre.
- **Estados:** carregando, vazio da consulta, sucesso, erro.
- **Wireframe:** `wireframe/04-alunos.svg`.

### 7.5 Empréstimos (`emprestimos.php`) — F3/F4/F5
Tela com 3 abas:

#### A) Novo empréstimo (F3)
- **Passo 1:** Matrícula do aluno* + Buscar aluno (mostra cartão do aluno).
- **Passo 2:** Livro disponível* + Confirmar empréstimo / Cancelar.
- **Mensagens:** sucesso com data prevista; aluno não encontrado; bloqueado até data; sem livro disponível; livro indisponível; erro genérico.
- **Estados:** carregando, vazio, bloqueado, sem livros, sucesso, erro.
- **Wireframe:** `wireframe/05a-emprestimos-novo.svg`.

#### B) Ativos (F3/F4/F5)
- **Tabela:** Aluno, Livro, Emprestado em, Prevista, Renovações, Status, Ações.
- **Ações:** Renovar +7 (se ativo e < 3) e Devolver (com confirmação).
- **Mensagens:** renovação sucesso; limite 3 renovações; já devolvido; devolução no prazo; devolução com atraso + bloqueio; erro genérico.
- **Estados:** carregando por linha, vazio, sucesso, erro, limite 3/3.
- **Wireframe:** `wireframe/05b-emprestimos-ativos.svg`.

#### C) Devolvidos (F4, histórico mínimo)
- **Tabela somente leitura:** Aluno, Livro, Emprestado em, Prevista, Devolvido em, Renovações, Resultado.
- **Mensagens/estados:** carregando histórico, vazio, erro ao carregar, sucesso (tabela exibida).
- **Wireframe:** `wireframe/05c-emprestimos-devolvidos.svg`.

### 7.6 Sair (`logout.php`) — F1
- Sem tela própria; ação encerra sessão e redireciona para login.
- Mensagem no login: “Sessão encerrada com sucesso.”
- Se sem sessão: redireciona silenciosamente.
- **Wireframe:** `wireframe/06-sair.svg`.

## 8. Responsividade e baixa visão

### 8.1 Celular (responsivo)
- Layout em 1 coluna.
- Menu quebra em linhas; ações principais visíveis.
- Campos e botões com largura total quando apropriado.
- Tabelas com rolagem horizontal ou cartões empilhados (Empréstimos prioriza cartões).
- Espaçamento suficiente para toque (mín. 44px).
- Sem depender de hover para ações essenciais.

### 8.2 Baixa visão
- Fonte maior (16–18px base; títulos 22–26px).
- Contraste alto (texto escuro em fundo claro; botões com contraste forte).
- Bordas/foco visíveis (contorno de foco perceptível, ex. 2–3px).
- Alvos de toque maiores (44–48px).
- Labels sempre visíveis; instruções e erros em texto claro.
- Status não depende só de cor: usar texto explícito (`LIVRE`, `BLOQUEADO ATÉ...`, `ATRASADO`, `NO PRAZO`, `COM ATRASO`).
- Mensagens próximas ao contexto e também no topo quando necessário.

## 9. Acessibilidade e comportamentos transversais

- HTML semântico: `header`, `nav`, `main`, `form`, `table`, `h1`.
- Todo input com `<label>`.
- Ordem de tabulação lógica e foco visível.
- Confirmação antes de devolver.
- Evitar duplo envio: desabilitar botão em processamento; no servidor validar estado/idempotência.
- Datas para operador: `DD/MM/AAAA`; banco: `YYYY-MM-DD`.
- Mensagens de bloqueio sempre com data de liberação.
- Erros técnicos não expostos (sem stack trace/PDO); mensagem genérica ao operador.

## 10. Fora de escopo (design)

- Dashboard com gráficos.
- Filtros avançados/modais complexos.
- Paginação avançada.
- Animações decorativas.
- Bibliotecas de ícones/frameworks CSS.
- Edição/exclusão inline.
- Telas de funcionalidades futuras (reservas, multas, login aluno, relatórios).
