# BiblioFácil — protótipo acadêmico

Sistema web de empréstimo de livros operado pelo bibliotecário. PHP puro + MySQL/MariaDB (XAMPP), sem frameworks nem build.

## Como executar

1. Inicie **Apache** e **MySQL** no XAMPP.
2. Importe, no phpMyAdmin (ou MySQL), os arquivos:
   - `sql/schema.sql`
   - `sql/seed.sql`
3. Copie `config/db.example.php` para `config/db.php` e ajuste as credenciais locais.
   - No XAMPP padrão: host `localhost`, banco `bibliofacil`, usuário `root`, senha vazia.
   - `config/db.php` está ignorado pelo Git.
4. Acesse:

   `http://localhost/controle/login.php`

## Login de exemplo

- Usuário: `usuario.biblioteca`
- Senha: `senha123`

> Credencial apenas de demonstração, presente em `sql/seed.sql`. Troque ao usar em outro ambiente.

## Páginas

| Página | Arquivo | Função |
|---|---|---|
| Abertura/login | `login.php` | Entrar como bibliotecário |
| Painel | `dashboard.php` | Atalhos e resumo |
| Livros | `livros.php` | Cadastrar e consultar livros |
| Alunos | `alunos.php` | Cadastrar e consultar alunos por matrícula |
| Empréstimos | `emprestimos.php` | Novo empréstimo, ativos e devolvidos |
| Sair | `logout.php` | Encerrar sessão |

## Regras do protótipo

- Prazo padrão: **14 dias**.
- Renovação: **+7 dias**, até **3 vezes** (máximo 35 dias).
- Atraso na devolução: bloqueio de **7 dias** a partir da data da devolução.
- Bloqueio acumulado: mantém o **maior** prazo vigente.
- Livro indisponível não aparece como opção de empréstimo.

## Dados de exemplo

O `seed.sql` cria livros, alunos, um empréstimo ativo e dois devolvidos (um no prazo e um com atraso), para que a interface já apareça realista.
