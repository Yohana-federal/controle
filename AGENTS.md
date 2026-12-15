# AGENTS.md — BiblioFácil

Guia para agentes/desenvolvedores trabalhando neste repositório.  
**Regra desta etapa:** não implementar funcionalidades; apenas documentação/planejamento quando solicitado.

## 1) Tecnologias permitidas

- **PHP** (puro, sem framework) — compatível com XAMPP.
- **MySQL/MariaDB** (via XAMPP).
- **HTML5 + CSS** (simples, sem build).
- **JavaScript** vanilla (apenas para melhorias de UX; validação real deve ser no servidor).
- **PDO** para acesso ao banco (prepared statements obrigatórios).
- Extensões PHP padrão (ex.: `pdo_mysql`, `mbstring`).

**Evitar / não usar (neste projeto):** frameworks (Laravel, Symfony), ORMs, Composer dependencies obrigatórias, build tools (npm/webpack), serviços externos (e-mail, APIs), bibliotecas de UI pesadas. O objetivo é um protótipo acadêmico simples para iniciante.

## 2) Fonte de verdade

- Especificação do produto: `PRODUCT.md` (consolidar os arquivos `deepseek_markdown_20261213_bfe286.md` e `deepseek_text_20261213_98af51.txt` em um único `PRODUCT.md` quando for executar a organização).
- As regras de negócio (prazo 14 dias, renovação +7 dias até 3x, bloqueio 7 dias a partir da devolução atrasada, mantém maior bloqueio vigente) devem ser seguidas exatamente como no PRODUCT.

## 3) Convenções

### Estrutura e nomes
- Arquivos em `snake_case` ou nomes simples em minúsculas (`login.php`, `db.php`).
- Um arquivo = uma responsabilidade clara (ex.: `config/db.php` só conecta; `includes/auth.php` só protege sessão).
- Páginas acessíveis pelo navegador na raiz ou em pasta clara; includes/config/sql/assets separados.

### PHP / banco
- Usar `<?php declare(strict_types=1); ?>` quando possível (opcional, mas preferível) e codificação UTF-8.
- **Sempre** usar PDO com prepared statements (`prepare` + `execute`); **nunca** interpolar dados do usuário em SQL.
- Usar `password_hash()` / `password_verify()` para senha do bibliotecário.
- Usar sessões PHP (`session_start`) para autenticação.
- Validar **no servidor**: campos obrigatórios, formato de e-mail, matrícula duplicada, regras de negócio (bloqueio, disponibilidade, limite de renovações, devolução única).
- Para operações que alteram mais de uma tabela/estado (empréstimo, devolução, renovação), usar **transação** (`beginTransaction`/`commit`/`rollBack`) e checar estado atual antes de gravar.
- Datas no banco como `DATE` (formato `YYYY-MM-DD`); usar `date('Y-m-d')` para “hoje” (servidor).
- Mensagens ao operador em **pt-BR**, claras e específicas (ex.: “Aluno bloqueado até DD/MM/AAAA.”).

### HTML/CSS/JS
- HTML semântico simples; formulários com `method="POST"` para ações que gravam.
- CSS em `assets/css/style.css` (sem inline excessivo).
- JS em `assets/js/app.js` apenas para UX (confirmação, máscara leve); não confiar em JS para segurança/validação.

### Git
- Commits pequenos e descritivos (pt-BR ou en), ex.: `cria schema do banco`, `implementa login`.
- Não commitar credenciais reais, dumps com dados sensíveis, ou arquivos temporários do SO/IDE.

## 4) Cuidados com segredos e dados

- **Nunca** commitar senha real de banco, usuário real do MySQL de produção, ou credenciais pessoais.
- Arquivo real de conexão: `config/db.php` (local). Versionar apenas `config/db.example.php` com placeholders:
  - `DB_HOST=localhost`, `DB_NAME=bibliofacil`, `DB_USER=seu_usuario`, `DB_PASS=sua_senha`.
- Adicionar ao `.gitignore` (mínimo): `config/db.php`, arquivos de IDE/OS (`.vscode/`, `.idea/`, `Thumbs.db`, `.DS_Store`), e qualquer `*.local.php`.
- `sql/seed.sql` deve conter apenas **exemplo** de usuário bibliotecário com senha hash de exemplo/documentada; ao instalar localmente, trocar a senha. Não usar senhas reais no repositório.
- Não registrar senhas em logs/mensagens. Não expor erros detalhados de PDO ao usuário final (mostrar mensagem genérica e logar detalhe localmente se necessário).

## 5) Procedimento de testes (manual)

Como não há framework de testes automatizados neste protótipo, usar verificação manual baseada nos critérios de aceitação do `PRODUCT.md`.

### Preparação do ambiente
1. Iniciar **Apache** e **MySQL** no XAMPP.
2. Criar o banco (ex.: `bibliofacil`) e importar `sql/schema.sql` (e `sql/seed.sql` se existir).
3. Copiar `config/db.example.php` para `config/db.php` e ajustar credenciais locais.
4. Acessar `http://localhost/controle/` no navegador.

### Checklist por funcionalidade
- **F1 Login:** sem sessão → redireciona p/ login; credencial errada → erro sem sessão; correta → dashboard; sair → sessão encerrada e URL interna protegida.
- **F2 Cadastros:** cadastrar livro (título+autor) → aparece como disponível; cadastrar aluno (nome, matrícula, e-mail obrigatório) → grava; e-mail vazio/inválido rejeitado; matrícula duplicada rejeitada; busca por matrícula retorna aluno ou “não encontrado”; listagem mostra disponibilidade.
- **F3 Empréstimo:** matrícula → mostra aluno → escolhe livro disponível → confirma; grava hoje / prevista=hoje+14; livro fica indisponível; livro indisponível não pode ser emprestado; aluno com `bloqueado_ate >= hoje` é impedido com data de liberação; aparece em ativos.
- **F4 Devolução:** devolução grava data e libera livro; no prazo → sem bloqueio; após prazo → `bloqueado_ate = data_devolucao + 7` (visível); some de ativos e aparece no histórico; não permite devolver duas vezes.
- **F5 Renovação:** renova ativo +7 dias e incrementa contador; na 3ª renovação bloqueia/oculta ação; não renova devolvido; nova data aparece; máximo 35 dias (14+21).

### Fluxo de aceitação final (MVP pronto)
Executar em sequência, sem erro e com mensagens claras:
1. Cadastrar um aluno (com e-mail) e um livro.
2. Emprestar o livro ao aluno (prazo 14 dias).
3. Renovar o empréstimo até 3 vezes (+7 dias cada).
4. Devolver o livro após a data prevista.
5. Confirmar aluno bloqueado por 7 dias e impedido de pegar novo livro.

### Casos de borda para verificar
- Matrícula duplicada; e-mail inválido/vazio; livro inexistente/indisponível.
- Duplo clique/duplo POST (não duplicar empréstimo/devolução).
- Empréstimo para aluno bloqueado no dia limite (`bloqueado_ate == hoje`).
- Renovação no limite (3ª permitida → contador 3; 4ª bloqueada).
- Tentativa de devolver/renovar empréstimo já devolvido.

### Registro
- Anotar resultado (OK/falha), passo reproduzido e evidência (mensagem/print) antes de considerar a tarefa concluída.
