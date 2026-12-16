<?php
declare(strict_types=1);

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

require_login();

$pdo = require __DIR__ . '/config/db.php';
$flash = get_flash();
$nome = operador_nome();

$livros_disponiveis = (int) $pdo->query(
    "SELECT COUNT(*)
     FROM exemplares e
     JOIN livros l ON l.id = e.livro_id
     WHERE e.removido_em IS NULL
       AND l.removido_em IS NULL
       AND NOT EXISTS (
           SELECT 1 FROM emprestimos em
           WHERE em.exemplar_id = e.id AND em.data_devolucao IS NULL
       )"
)->fetchColumn();

$emprestimos_ativos = (int) $pdo->query('SELECT COUNT(*) FROM emprestimos WHERE data_devolucao IS NULL')->fetchColumn();
$alunos_bloqueados = (int) $pdo->query("SELECT COUNT(*) FROM alunos WHERE removido_em IS NULL AND bloqueado_ate >= CURDATE()")->fetchColumn();

$active_page = 'dashboard';
$page_title = 'Painel';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <p class="eyebrow">Visão geral</p>
  <h1 class="page-title">Painel</h1>
  <p class="page-subtitle">Bem-vindo(a), <?= e($nome) ?>. Escolha uma operação para começar.</p>
</div>

<div class="alert-area">
  <?php if ($flash !== null): ?>
    <?= render_alert($flash['type'], $flash['title'], $flash['text']) ?>
  <?php endif; ?>
</div>

<section class="stats-grid" aria-label="Resumo do sistema">
  <div class="stat-card">
    <span class="stat-label">Exemplares disponíveis</span>
    <strong class="stat-value"><?= $livros_disponiveis ?></strong>
    <span class="stat-hint">Prontos para empréstimo</span>
  </div>
  <div class="stat-card">
    <span class="stat-label">Empréstimos ativos</span>
    <strong class="stat-value"><?= $emprestimos_ativos ?></strong>
    <span class="stat-hint">Acompanhe prazos e renovações</span>
  </div>
  <div class="stat-card">
    <span class="stat-label">Alunos bloqueados hoje</span>
    <strong class="stat-value"><?= $alunos_bloqueados ?></strong>
    <span class="stat-hint">Bloqueio vigente por atraso</span>
  </div>
</section>

<section class="panel" aria-labelledby="atalhos-titulo">
  <div class="panel-header">
    <h2 id="atalhos-titulo" class="panel-title">Atalhos</h2>
    <p class="panel-subtitle">Acesso rápido às operações do sistema.</p>
  </div>
  <div class="panel-body">
    <div class="shortcut-grid">
      <a class="shortcut-card" href="livros.php">
        <span class="shortcut-icon" aria-hidden="true">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="M12 6.25278V19.2528M12 6.25278C10.8321 5.47686 9.24649 5 7.5 5C5.75351 5 4.16789 5.47686 3 6.25278V19.2528C4.16789 18.4769 5.75351 18 7.5 18C9.24649 18 10.8321 18.4769 12 19.2528M12 6.25278C13.1679 5.47686 14.7535 5 16.5 5C18.2465 5 19.8321 5.47686 21 6.25278V19.2528C19.8321 18.4769 18.2465 18 16.5 18C14.7535 18 13.1679 18.4769 12 19.2528" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </span>
        <strong>Livros</strong>
        <span>Cadastrar títulos, gerar exemplares e consultar disponibilidade.</span>
        <span class="shortcut-arrow" aria-hidden="true">→</span>
      </a>
      <a class="shortcut-card" href="alunos.php">
        <span class="shortcut-icon" aria-hidden="true">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM12 14a7 7 0 0 0-7 7h14a7 7 0 0 0-7-7Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </span>
        <strong>Alunos</strong>
        <span>Cadastrar e consultar aluno por matrícula.</span>
        <span class="shortcut-arrow" aria-hidden="true">→</span>
      </a>
      <a class="shortcut-card" href="emprestimos.php?aba=novo">
        <span class="shortcut-icon" aria-hidden="true">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </span>
        <strong>Empréstimos</strong>
        <span>Registrar empréstimo, renovar e devolver.</span>
        <span class="shortcut-arrow" aria-hidden="true">→</span>
      </a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
