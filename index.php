<?php
declare(strict_types=1);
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

        <p class="support-note">
          Dúvida de acesso? Procure a coordenação da biblioteca.
        </p>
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
              <div id="alert-message" class="app-alert app-alert-info" role="status">
                <span class="app-alert-icon" aria-hidden="true">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M12 16v-4m0-4h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
                <div>
                  <p class="app-alert-title">Faça login para continuar.</p>
                  <p class="app-alert-text">Use o usuário e a senha cadastrados para o bibliotecário.</p>
                </div>
              </div>
            </div>

            <form id="login-form" class="login-form" action="#" method="post" novalidate>
              <div class="field">
                <label class="field-label" for="usuario">Usuário <span class="required" aria-hidden="true">*</span></label>
                <input
                  type="text"
                  id="usuario"
                  name="usuario"
                  class="input app-input"
                  placeholder="Ex.: maria.biblioteca"
                  autocomplete="username"
                  autocapitalize="none"
                  spellcheck="false"
                  required
                  aria-required="true"
                  aria-describedby="usuario-ajuda"
                  value="maria.biblioteca"
                >
                <p id="usuario-ajuda" class="field-hint">Digite o usuário fornecido pela biblioteca.</p>
              </div>

              <div class="field">
                <div class="label-row">
                  <label class="field-label" for="senha">Senha <span class="required" aria-hidden="true">*</span></label>
                  <button type="button" id="toggle-senha" class="link-button" aria-controls="senha" aria-pressed="false">
                    Mostrar senha
                  </button>
                </div>
                <input
                  type="password"
                  id="senha"
                  name="senha"
                  class="input app-input"
                  placeholder="Digite sua senha"
                  autocomplete="current-password"
                  required
                  aria-required="true"
                  aria-describedby="senha-ajuda"
                  value="Senha@2026"
                >
                <p id="senha-ajuda" class="field-hint">A senha diferencia maiúsculas de minúsculas.</p>
              </div>

              <div class="form-meta">
                <label class="remember-label" for="lembrar">
                  <input type="checkbox" id="lembrar" name="lembrar" class="checkbox checkbox-primary remember-check">
                  <span>Lembrar meu usuário neste computador</span>
                </label>
              </div>

              <button type="submit" id="btn-entrar" class="btn btn-primary btn-entrar">
                <span class="btn-label">Entrar</span>
              </button>

              <p class="form-footnote"><span class="required">*</span> Campos obrigatórios.</p>
            </form>
          </div>
        </div>

        <p class="environment-note" aria-label="Ambiente de demonstração">
          Ambiente de demonstração local • Dados fictícios
        </p>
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
