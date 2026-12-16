-- BiblioFácil — dados de exemplo (protótipo acadêmico)
-- Usuário padrão (controle de acesso): Biblioteca@restrito.com.br / Contr013
-- Troque a senha ao instalar localmente. Hash gerado com password_hash('Contr013', PASSWORD_DEFAULT).
USE restrito;

INSERT INTO usuarios (id, nome, email, senha_hash) VALUES
(1, 'Bibliotecária', 'Biblioteca@restrito.com.br', '$2y$12$aYgF5wbmR9u7nQyOs5YSvuUL2fbChI3AbMEhPfZWTR9L17e4owEZa')
ON DUPLICATE KEY UPDATE
  nome = VALUES(nome),
  email = VALUES(email),
  senha_hash = VALUES(senha_hash);

INSERT IGNORE INTO alunos (id, nome, matricula, email, bloqueado_ate) VALUES
(1, 'Ana Beatriz Souza', '202400112', 'ana.souza@aluno.uf.br', NULL),
(2, 'Carlos Eduardo Lima', '202400135', 'carlos.lima@aluno.uf.br', NULL),
(3, 'Fernanda Rocha', '202400158', 'fernanda.rocha@aluno.uf.br', DATE_ADD(CURDATE(), INTERVAL 4 DAY));

INSERT IGNORE INTO livros (id, titulo, autor, isbn, disponivel) VALUES
(1, 'Dom Casmurro', 'Machado de Assis', '9788535902778', 0),
(2, '1984', 'George Orwell', '9788535914847', 1),
(3, 'O Pequeno Príncipe', 'Antoine de Saint-Exupéry', '9788522030698', 1),
(4, 'Capitães da Areia', 'Jorge Amado', '9788535910528', 1),
(5, 'Memórias Póstumas de Brás Cubas', 'Machado de Assis', NULL, 1);

-- Empréstimo ativo: Ana / Dom Casmurro (com 1 renovação)
INSERT IGNORE INTO emprestimos (id, aluno_id, livro_id, data_emprestimo, data_prevista, data_devolucao, renovacoes) VALUES
(1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 9 DAY), NULL, 1);

-- Histórico: devolução no prazo (Carlos / 1984)
INSERT IGNORE INTO emprestimos (id, aluno_id, livro_id, data_emprestimo, data_prevista, data_devolucao, renovacoes) VALUES
(2, 2, 2, DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_SUB(CURDATE(), INTERVAL 16 DAY), DATE_SUB(CURDATE(), INTERVAL 20 DAY), 0);

-- Histórico: devolução com atraso (Fernanda / O Pequeno Príncipe) => bloqueio vigente
INSERT IGNORE INTO emprestimos (id, aluno_id, livro_id, data_emprestimo, data_prevista, data_devolucao, renovacoes) VALUES
(3, 3, 3, DATE_SUB(CURDATE(), INTERVAL 40 DAY), DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_SUB(CURDATE(), INTERVAL 3 DAY), 0);
