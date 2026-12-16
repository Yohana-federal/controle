<?php
declare(strict_types=1);

require __DIR__ . '/includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$logado = !empty($_SESSION['usuario_id']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Como chegar — BiblioFácil</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flyonui@2.4.1/flyonui.css">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
  <a class="skip-link" href="#conteudo-principal">Pular para o conteúdo principal</a>
  <div class="page-shell">
    <header class="site-header" aria-label="Cabeçalho">
      <div class="brand-mark" aria-hidden="true">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M12 6.25278V19.2528M12 6.25278C10.8321 5.47686 9.24649 5 7.5 5C5.75351 5 4.16789 5.47686 3 6.25278V19.2528C4.16789 18.4769 5.75351 18 7.5 18C9.24649 18 10.8321 18.4769 12 19.2528M12 6.25278C13.1679 5.47686 14.7535 5 16.5 5C18.2465 5 19.8321 5.47686 21 6.25278V19.2528C19.8321 18.4769 18.2465 18 16.5 18C14.7535 18 13.1679 18.4769 12 19.2528" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
      </div>
      <div class="brand-text">
        <span class="brand-name">BiblioFácil</span>
        <span class="brand-tagline">Sistema de empréstimos da biblioteca</span>
      </div>
    </header>

    <main id="conteudo-principal" class="app-main" tabindex="-1">
      <section class="panel" aria-labelledby="como-chegar-titulo">
        <div class="panel-header">
          <p class="eyebrow">Página pública</p>
          <h1 id="como-chegar-titulo" class="page-title">Como chegar</h1>
          <p class="panel-subtitle">Localização e atendimento da biblioteca.</p>
        </div>
        <div class="panel-body">
          <p><strong>Endereço:</strong> Campus Universitário, Bloco da Biblioteca — Sala 01.</p>
          <p style="margin-top:8px;"><strong>Horário:</strong> Segunda a sexta, das 8h às 18h.</p>
          <p style="margin-top:8px;">Esta página é pública e pode ser acessada sem login.</p>
          <div class="form-actions" style="margin-top:18px;">
            <?php if ($logado): ?>
              <a class="btn btn-primary" href="dashboard.php">Ir para o painel</a>
            <?php else: ?>
              <a class="btn btn-primary" href="login.php">Fazer login</a>
            <?php endif; ?>
            <a class="btn btn-secondary" href="quem_somos.php">Quem somos</a>
          </div>
        </div>
      </section>
    </main>

    <footer class="site-footer">
      <p>BiblioFácil — Protótipo acadêmico</p>
      <p class="footer-muted">Acesso interno da biblioteca</p>
    </footer>
  </div>
</body>
</html>
