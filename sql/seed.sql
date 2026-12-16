-- BiblioFÃ¡cil â€” dados de exemplo (protÃ³tipo acadÃªmico)
-- Senha padrÃ£o dos dois bibliotecÃ¡rios: Bibli@123
-- Hash gerado com password_hash('Bibli@123', PASSWORD_DEFAULT).
USE restrito;

INSERT INTO bibliotecarios (id, usuario, email, senha_hash, perfil, ativo) VALUES
(1, 'admin', 'admin@bibliofacil.local', '$2y$12$0h0m2vOqgD0n7K0mV8xN2O1pX0v5m1b8mYj4kqJ1m5dYc8nq4bK6S', 'admin', 1),
(2, 'operador', 'operador@bibliofacil.local', '$2y$12$0h0m2vOqgD0n7K0mV8xN2O1pX0v5m1b8mYj4kqJ1m5dYc8nq4bK6S', 'operador', 1)
ON DUPLICATE KEY UPDATE
  usuario = VALUES(usuario),
  email = VALUES(email),
  senha_hash = VALUES(senha_hash),
  perfil = VALUES(perfil),
  ativo = VALUES(ativo);

-- Alunos (matrÃ­cula imutÃ¡vel)
INSERT INTO alunos (id, matricula, nome, email, telefone, curso, bloqueado_ate, removido_em) VALUES
(1, '202400112', 'Ana Beatriz Souza', 'ana.souza@aluno.uf.br', '(11) 90000-0112', 'Pedagogia', NULL, NULL),
(2, '202400135', 'Carlos Eduardo Lima', 'carlos.lima@aluno.uf.br', '(11) 90000-0135', 'Sistemas de InformaÃ§Ã£o', NULL, NULL),
(3, '202400158', 'Fernanda Rocha', 'fernanda.rocha@aluno.uf.br', '(11) 90000-0158', 'Letras', DATE_ADD(CURDATE(), INTERVAL 4 DAY), NULL)
ON DUPLICATE KEY UPDATE
  nome = VALUES(nome), email = VALUES(email), telefone = VALUES(telefone), curso = VALUES(curso), bloqueado_ate = VALUES(bloqueado_ate), removido_em = VALUES(removido_em);

-- Livros (tÃ­tulos)
INSERT INTO livros (id, titulo, autor, removido_em) VALUES
(1, 'Dom Casmurro', 'Machado de Assis', NULL),
(2, '1984', 'George Orwell', NULL),
(3, 'O Pequeno PrÃ­ncipe', 'Antoine de Saint-ExupÃ©ry', NULL)
ON DUPLICATE KEY UPDATE titulo = VALUES(titulo), autor = VALUES(autor), removido_em = VALUES(removido_em);

-- Exemplares (cÃ³digos por cÃ³pia fÃ­sica)
INSERT INTO exemplares (id, livro_id, codigo, removido_em) VALUES
(1, 1, 'DC0001', NULL),
(2, 1, 'DC0002', NULL),
(3, 2, 'N1984001', NULL),
(4, 3, 'OPP0001', NULL)
ON DUPLICATE KEY UPDATE livro_id = VALUES(livro_id), codigo = VALUES(codigo), removido_em = VALUES(removido_em);

-- EmprÃ©stimos (1 registro = 1 exemplar)
-- Ana: exemplar DC0001 ativo (renovado 1x)
INSERT INTO emprestimos (id, aluno_id, exemplar_id, data_emprestimo, data_prevista, data_devolucao, renovacoes_qtd) VALUES
(1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 16 DAY), NULL, 1)
ON DUPLICATE KEY UPDATE aluno_id=VALUES(aluno_id), exemplar_id=VALUES(exemplar_id), data_emprestimo=VALUES(data_emprestimo), data_prevista=VALUES(data_prevista), data_devolucao=VALUES(data_devolucao), renovacoes_qtd=VALUES(renovacoes_qtd);

-- Carlos: 1984 devolvido no prazo
INSERT INTO emprestimos (id, aluno_id, exemplar_id, data_emprestimo, data_prevista, data_devolucao, renovacoes_qtd) VALUES
(2, 2, 3, DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_SUB(CURDATE(), INTERVAL 16 DAY), DATE_SUB(CURDATE(), INTERVAL 20 DAY), 0)
ON DUPLICATE KEY UPDATE aluno_id=VALUES(aluno_id), exemplar_id=VALUES(exemplar_id), data_emprestimo=VALUES(data_emprestimo), data_prevista=VALUES(data_prevista), data_devolucao=VALUES(data_devolucao), renovacoes_qtd=VALUES(renovacoes_qtd);

-- Fernanda: O Pequeno PrÃ­ncipe devolvido com atraso (bloqueio vigente no cadastro)
INSERT INTO emprestimos (id, aluno_id, exemplar_id, data_emprestimo, data_prevista, data_devolucao, renovacoes_qtd) VALUES
(3, 3, 4, DATE_SUB(CURDATE(), INTERVAL 40 DAY), DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_SUB(CURDATE(), INTERVAL 3 DAY), 0)
ON DUPLICATE KEY UPDATE aluno_id=VALUES(aluno_id), exemplar_id=VALUES(exemplar_id), data_emprestimo=VALUES(data_emprestimo), data_prevista=VALUES(data_prevista), data_devolucao=VALUES(data_devolucao), renovacoes_qtd=VALUES(renovacoes_qtd);

