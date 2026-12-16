<?php
declare(strict_types=1);

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

require_login();

$pdo = require __DIR__ . '/config/db.php';
$flash = get_flash();

$total_livros = (int) $pdo->query('SELECT COUNT(*) FROM livros WHERE removido_em IS NULL')->fetchColumn();
$total_alunos = (int) $pdo->query('SELECT COUNT(*) FROM alunos WHERE removido_em IS NULL')->fetchColumn();
$total_emprestimos = (int) $pdo->query('SELECT COUNT(*) FROM emprestimos')->fetchColumn();

$active_page = 'crud';
$page_title = 'Início do CRUD';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <p class="eyebrow">Cadastros</p>
  <h1 class="page-title">Início do CRUD</h1>
  <p class="page-subtitle">Escolha o cadastro que deseja gerenciar.</p>
</div>

<div class="alert-area">
  <?php if ($flash !== null): ?>
    <?= render_alert($flash['type'], $flash['title'], $flash['text']) ?>
  <?php endif; ?>
</div>

<section class="stats-grid" aria-label="Resumo dos cadastros">
  <div class="stat-card">
    <span class="stat-label">Livros cadastrados</span>
    <strong class="stat-value"><?= $total_livros ?></strong>
    <span class="stat-hint">Títulos ativos no catálogo</span>
  </div>
  <div class="stat-card">
    <span class="stat-label">Alunos cadastrados</span>
    <strong class="stat-value"><?= $total_alunos ?></strong>
    <span class="stat-hint">Registros ativos no cadastro</span>
  </div>
  <div class="stat-card">
    <span class="stat-label">Empréstimos</span>
    <strong class="stat-value"><?= $total_emprestimos ?></strong>
    <span class="stat-hint">Empréstimos registrados</span>
  </div>
</section>

<section class="panel" aria-labelledby="crud-cadastros">
  <div class="panel-header">
    <h2 id="crud-cadastros" class="panel-title">Cadastros disponíveis</h2>
    <p class="panel-subtitle">Acesse a lista, visualize detalhes e use os ícones para editar ou excluir.</p>
  </div>
  <div class="panel-body">
    <div class="shortcut-grid">
      <a class="shortcut-card" href="livros.php">
        <span class="shortcut-icon" aria-hidden="true">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="M12 6.25278V19.2528M12 6.25278C10.8321 5.47686 9.24649 5 7.5 5C5.75351 5 4.16789 5.47686 3 6.25278V19.2528C4.16789 18.4769 5.75351 18 7.5 18C9.24649 18 10.8321 18.4769 12 19.2528M12 6.25278C13.1679 5.47686 14.7535 5 16.5 5C18.2465 5 19.8321 5.47686 21 6.25278V19.2528C19.8321 18.4769 18.2465 18 16.5 18C14.7535 18 13.1679 18.4769 12 19.2528" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </span>
        <strong>Livros</strong>
        <span>Lista de livros, detalhes, editar e excluir.</span>
        <span class="shortcut-arrow" aria-hidden="true">→</span>
      </a>
      <a class="shortcut-card" href="alunos.php">
        <span class="shortcut-icon" aria-hidden="true">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM12 14a7 7 0 0 0-7 7h14a7 7 0 0 0-7-7Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </span>
        <strong>Alunos</strong>
        <span>Lista de alunos, detalhes, editar e excluir.</span>
        <span class="shortcut-arrow" aria-hidden="true">→</span>
      </a>
      <a class="shortcut-card" href="emprestimos.php">
        <span class="shortcut-icon" aria-hidden="true">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </span>
        <strong>Empréstimos</strong>
        <span>Lista de empréstimos, detalhes, editar e excluir.</span>
        <span class="shortcut-arrow" aria-hidden="true">→</span>
      </a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
