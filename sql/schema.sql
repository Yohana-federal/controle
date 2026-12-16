-- BiblioFácil — estrutura do banco (MySQL/MariaDB via XAMPP)
-- Banco de acesso restrito do sistema.
CREATE DATABASE IF NOT EXISTS restrito
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE restrito;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome VARCHAR(120) NOT NULL,
  email VARCHAR(150) NOT NULL,
  senha_hash VARCHAR(255) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_usuarios_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS alunos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome VARCHAR(120) NOT NULL,
  matricula VARCHAR(40) NOT NULL,
  email VARCHAR(150) NOT NULL,
  bloqueado_ate DATE NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_alunos_matricula (matricula)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS livros (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titulo VARCHAR(180) NOT NULL,
  autor VARCHAR(120) NOT NULL,
  isbn VARCHAR(20) NULL DEFAULT NULL,
  disponivel TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS emprestimos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  aluno_id INT UNSIGNED NOT NULL,
  livro_id INT UNSIGNED NOT NULL,
  data_emprestimo DATE NOT NULL,
  data_prevista DATE NOT NULL,
  data_devolucao DATE NULL DEFAULT NULL,
  renovacoes INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_emprestimos_aluno (aluno_id),
  KEY idx_emprestimos_livro (livro_id),
  KEY idx_emprestimos_prevista (data_prevista),
  CONSTRAINT fk_emprestimos_aluno FOREIGN KEY (aluno_id) REFERENCES alunos (id),
  CONSTRAINT fk_emprestimos_livro FOREIGN KEY (livro_id) REFERENCES livros (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
