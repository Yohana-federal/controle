<?php
declare(strict_types=1);

/** @var string $active_page */
/** @var string $page_title */

$active_page = $active_page ?? '';
$page_title = $page_title ?? 'BiblioFácil';
$nome_operador = function_exists('operador_nome') ? operador_nome() : 'Bibliotecário';
$perfil = function_exists('operador_perfil') ? operador_perfil() : '';

$menu = [
    'dashboard' => ['dashboard.php', 'Painel'],
    'crud' => ['crud.php', 'Início do CRUD'],
    'livros' => ['livros.php', 'Livros'],
    'alunos' => ['alunos.php', 'Alunos'],
    'emprestimos' => ['emprestimos.php', 'Empréstimos'],
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($page_title) ?> — BiblioFácil</title>
  <meta name="description" content="Sistema de empréstimos da biblioteca — protótipo acadêmico.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flyonui@2.4.1/flyonui.css">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="app-page">
  <a class="skip-link" href="#conteudo-principal">Pular para o conteúdo principal</a>

  <div class="page-shell">
    <header class="app-header" aria-label="Cabeçalho do sistema">
      <a class="app-brand app-brand-link" href="dashboard.php" aria-label="Página inicial">
        <span class="brand-mark" aria-hidden="true">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M12 6.25278V19.2528M12 6.25278C10.8321 5.47686 9.24649 5 7.5 5C5.75351 5 4.16789 5.47686 3 6.25278V19.2528C4.16789 18.4769 5.75351 18 7.5 18C9.24649 18 10.8321 18.4769 12 19.2528M12 6.25278C13.1679 5.47686 14.7535 5 16.5 5C18.2465 5 19.8321 5.47686 21 6.25278V19.2528C19.8321 18.4769 18.2465 18 16.5 18C14.7535 18 13.1679 18.4769 12 19.2528" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </span>
        <span class="app-brand-name">BiblioFácil</span>
        <span class="app-brand-tagline">Empréstimos da biblioteca</span>
      </a>

      <div class="app-user">
        <span class="user-label"><?= $perfil === 'admin' ? 'Admin' : 'Operador' ?></span>
        <span class="user-name"><?= e($nome_operador) ?></span>
        <a href="logout.php" class="btn btn-ghost btn-sm">Sair</a>
      </div>
    </header>

    <nav class="app-nav" aria-label="Menu principal">
      <?php foreach ($menu as $key => $item): ?>
        <a href="<?= e($item[0]) ?>" class="nav-link<?= $active_page === $key ? ' active' : '' ?>"<?= $active_page === $key ? ' aria-current="page"' : '' ?>>
          <?= e($item[1]) ?>
        </a>
      <?php endforeach; ?>
    </nav>

    <main id="conteudo-principal" class="app-main" tabindex="-1">
