-- BiblioFácil — estrutura do banco (MySQL/MariaDB via XAMPP)
-- Modelo lógico aprovado (bibliotecários, alunos, livros/exemplares, empréstimos por item).
CREATE DATABASE IF NOT EXISTS restrito
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE restrito;

CREATE TABLE IF NOT EXISTS bibliotecarios (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario VARCHAR(50) NOT NULL,
  email VARCHAR(120) NOT NULL,
  senha_hash VARCHAR(255) NOT NULL,
  perfil ENUM('admin','operador') NOT NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_bibliotecarios_usuario (usuario),
  UNIQUE KEY uq_bibliotecarios_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS alunos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  matricula VARCHAR(30) NOT NULL,
  nome VARCHAR(120) NOT NULL,
  email VARCHAR(120) NOT NULL,
  telefone VARCHAR(30) NOT NULL,
  curso VARCHAR(120) NOT NULL,
  bloqueado_ate DATE NULL DEFAULT NULL,
  removido_em DATETIME NULL DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_alunos_matricula (matricula)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS livros (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titulo VARCHAR(200) NOT NULL,
  autor VARCHAR(120) NOT NULL,
  removido_em DATETIME NULL DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exemplares (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  livro_id INT UNSIGNED NOT NULL,
  codigo VARCHAR(20) NOT NULL,
  removido_em DATETIME NULL DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_exemplares_codigo (codigo),
  KEY idx_exemplares_livro (livro_id),
  CONSTRAINT fk_exemplares_livro FOREIGN KEY (livro_id) REFERENCES livros (id)
    ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS emprestimos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  aluno_id INT UNSIGNED NOT NULL,
  exemplar_id INT UNSIGNED NOT NULL,
  data_emprestimo DATE NOT NULL,
  data_prevista DATE NOT NULL,
  data_devolucao DATE NULL DEFAULT NULL,
  renovacoes_qtd TINYINT UNSIGNED NOT NULL DEFAULT 0,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_emprestimos_aluno (aluno_id),
  KEY idx_emprestimos_exemplar (exemplar_id),
  KEY idx_emprestimos_data_devolucao (data_devolucao),
  CONSTRAINT fk_emprestimos_aluno FOREIGN KEY (aluno_id) REFERENCES alunos (id)
    ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_emprestimos_exemplar FOREIGN KEY (exemplar_id) REFERENCES exemplares (id)
    ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_emprestimos_renovacoes CHECK (renovacoes_qtd BETWEEN 0 AND 3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
