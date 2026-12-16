<?php
declare(strict_types=1);

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

require_guest();

$email = '';
$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $senha = (string) ($_POST['senha'] ?? '');

    if ($email === '' || $senha === '') {
        $erro = [
            'type' => 'error',
            'title' => 'Preencha e-mail e senha.',
            'text' => 'Informe os dois campos para entrar no sistema.',
        ];
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = [
            'type' => 'error',
            'title' => 'E-mail inválido.',
            'text' => 'Informe um e-mail válido para continuar.',
        ];
    } else {
        try {
            $pdo = require __DIR__ . '/config/db.php';
            $stmt = $pdo->prepare('SELECT id, nome, email, senha_hash FROM usuarios WHERE email = :email LIMIT 1');
            $stmt->execute([':email' => $email]);
            $row = $stmt->fetch();

            if ($row && password_verify($senha, (string) $row['senha_hash'])) {
                session_regenerate_id(true);
                $_SESSION['usuario_id'] = (int) $row['id'];
                $_SESSION['usuario_nome'] = (string) $row['nome'];
                $_SESSION['usuario_email'] = (string) $row['email'];
                set_flash('success', 'Bem-vindo(a), ' . $row['nome'] . '.', 'Você entrou no sistema BiblioFácil.');
                redirect('dashboard.php');
            }

            $erro = [
                'type' => 'error',
                'title' => 'E-mail ou senha inválidos.',
                'text' => 'Confira os dados informados e tente novamente.',
            ];
        } catch (PDOException $e) {
            error_log('BiblioFácil - erro no login: ' . $e->getMessage());
            $erro = [
                'type' => 'error',
                'title' => 'Não foi possível entrar.',
                'text' => 'Tente novamente em instantes.',
            ];
        }
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BiblioFácil — Login</title>
  <meta name="description" content="Acesso do bibliotecário ao sistema BiblioFácil.">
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

    <main id="conteudo-principal" class="login-main" tabindex="-1">
      <section class="login-intro" aria-labelledby="intro-titulo">
        <p class="eyebrow">Acesso restrito</p>
        <h1 id="intro-titulo">Bem-vindo(a) ao BiblioFácil</h1>
        <p class="intro-text">
          Acesse o sistema para registrar empréstimos, devoluções e renovações com segurança e agilidade.
        </p>

        <ul class="feature-list" aria-label="Recursos do sistema">
          <li class="feature-item">
            <span class="feature-icon" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
            <span><strong>Controle simples</strong> de livros, alunos e empréstimos.</span>
          </li>
          <li class="feature-item">
            <span class="feature-icon" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
            <span><strong>Prazos claros</strong> para devolução e renovação.</span>
          </li>
          <li class="feature-item">
            <span class="feature-icon" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM12 14a7 7 0 0 0-7 7h14a7 7 0 0 0-7-7Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
            <span><strong>Uso exclusivo</strong> do bibliotecário autorizado.</span>
          </li>
        </ul>

        <p class="support-note">Dúvida de acesso? Procure a coordenação da biblioteca.</p>
      </section>

      <section class="login-card-wrap" aria-labelledby="login-titulo">
        <div class="card login-card">
          <div class="card-body">
            <div class="card-heading">
              <p class="eyebrow eyebrow-muted">Entrada</p>
              <h2 id="login-titulo" class="card-title">Acesso do bibliotecário</h2>
              <p class="card-subtitle">Informe suas credenciais para continuar.</p>
            </div>

            <div id="alert-area" class="alert-area" aria-live="polite">
              <?php if ($erro !== null): ?>
                <?= render_alert($erro['type'], $erro['title'], $erro['text']) ?>
              <?php elseif ($flash !== null): ?>
                <?= render_alert($flash['type'], $flash['title'], $flash['text']) ?>
              <?php elseif (($_GET['msg'] ?? '') === 'sessao'): ?>
                <?= render_alert('info', 'Faça login para continuar.', 'Sua sessão expirou ou você tentou acessar uma página interna.') ?>
              <?php else: ?>
                <?= render_alert('info', 'Faça login para continuar.', 'Use o e-mail e a senha cadastrados para acessar o sistema.') ?>
              <?php endif; ?>
            </div>

            <form id="login-form" class="login-form" action="login.php" method="post" novalidate data-loading>
              <div class="field">
                <label class="field-label" for="email">E-mail <span class="required" aria-hidden="true">*</span></label>
                <input
                  type="email"
                  id="email"
                  name="email"
                  class="input app-input"
                  placeholder="Ex.: Biblioteca@restrito.com.br"
                  autocomplete="email"
                  autocapitalize="none"
                  spellcheck="false"
                  required
                  aria-required="true"
                  aria-describedby="email-ajuda email-erro"
                  value="<?= e($email) ?>"
                >
                <p id="email-ajuda" class="field-hint">Digite o e-mail cadastrado para acesso.</p>
                <p id="email-erro" class="field-error" aria-live="polite"></p>
              </div>

              <div class="field">
                <div class="label-row">
                  <label class="field-label" for="senha">Senha <span class="required" aria-hidden="true">*</span></label>
                  <button type="button" id="toggle-senha" class="link-button" aria-controls="senha" aria-pressed="false">Mostrar senha</button>
                </div>
                <input
                  type="password"
                  id="senha"
                  name="senha"
                  class="input app-input"
                  placeholder="Ex.: sua senha"
                  autocomplete="current-password"
                  required
                  aria-required="true"
                  aria-describedby="senha-ajuda senha-caps senha-erro"
                >
                <p id="senha-ajuda" class="field-hint">A senha diferencia maiúsculas de minúsculas.</p>
                <p id="senha-caps" class="field-caps" aria-live="polite" hidden>Caps Lock está ativado.</p>
                <p id="senha-erro" class="field-error" aria-live="polite"></p>
              </div>

              <div class="form-meta">
                <label class="remember-label" for="lembrar">
                  <input type="checkbox" id="lembrar" name="lembrar" class="checkbox checkbox-primary remember-check">
                  <span>Lembrar meu e-mail neste computador</span>
                </label>
              </div>

              <button type="submit" id="btn-entrar" class="btn btn-primary btn-entrar" data-loading-text="Entrando...">
                <span class="btn-label">Entrar</span>
              </button>

              <p class="form-footnote"><span class="required">*</span> Campos obrigatórios.</p>
            </form>
          </div>
        </div>

        <p class="environment-note">Ambiente de demonstração local • Dados fictícios</p>
      </section>
    </main>

    <footer class="site-footer">
      <p>BiblioFácil — Protótipo acadêmico</p>
      <p class="footer-muted">Acesso interno da biblioteca</p>
    </footer>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/flyonui@2.4.1/flyonui.js"></script>
  <script src="assets/js/app.js"></script>
</body>
</html>
