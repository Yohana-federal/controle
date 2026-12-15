<?php
declare(strict_types=1);

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

require_login();

$pdo = require __DIR__ . '/config/db.php';
$flash = get_flash();

$old = ['nome' => '', 'matricula' => '', 'email' => ''];
$errors = [];
$resultado = null;
$mensagem_busca = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = [
        'nome' => trim((string) ($_POST['nome'] ?? '')),
        'matricula' => trim((string) ($_POST['matricula'] ?? '')),
        'email' => trim((string) ($_POST['email'] ?? '')),
    ];

    if ($old['nome'] === '') {
        $errors[] = 'Informe o nome.';
    }
    if ($old['matricula'] === '') {
        $errors[] = 'Informe a matrícula.';
    }
    if ($old['email'] === '' || filter_var($old['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors[] = 'Informe um e-mail válido.';
    }

    if ($errors === []) {
        try {
            $check = $pdo->prepare('SELECT COUNT(*) FROM alunos WHERE matricula = :matricula');
            $check->execute([':matricula' => $old['matricula']]);
            if ((int) $check->fetchColumn() > 0) {
                $errors[] = 'Já existe um aluno com esta matrícula.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO alunos (nome, matricula, email, bloqueado_ate) VALUES (:nome, :matricula, :email, NULL)');
                $stmt->execute([
                    ':nome' => $old['nome'],
                    ':matricula' => $old['matricula'],
                    ':email' => $old['email'],
                ]);
                set_flash('success', 'Aluno cadastrado com sucesso.', 'Use a consulta por matrícula para ver a ficha do aluno.');
                redirect('alunos.php');
            }
        } catch (PDOException $e) {
            error_log('BiblioFácil - erro ao cadastrar aluno: ' . $e->getMessage());
            $errors[] = 'Não foi possível cadastrar o aluno. Tente novamente.';
        }
    }
}

$matricula_busca = trim((string) ($_GET['matricula'] ?? ''));
if ($matricula_busca !== '') {
    try {
        $stmt = $pdo->prepare('SELECT id, nome, matricula, email, bloqueado_ate FROM alunos WHERE matricula = :matricula LIMIT 1');
        $stmt->execute([':matricula' => $matricula_busca]);
        $resultado = $stmt->fetch() ?: null;

        if ($resultado === null) {
            $mensagem_busca = ['type' => 'error', 'title' => 'Aluno não encontrado para a matrícula informada.', 'text' => 'Confira a matrícula digitada.'];
        } elseif (is_blocked($resultado['bloqueado_ate'] ?: null)) {
            $mensagem_busca = [
                'type' => 'warning',
                'title' => 'Aluno com bloqueio ativo até ' . format_date($resultado['bloqueado_ate']) . '.',
                'text' => 'Não pode realizar novos empréstimos até esta data.',
            ];
        } else {
            $mensagem_busca = ['type' => 'info', 'title' => 'Aluno sem bloqueio ativo.', 'text' => 'Pode realizar novos empréstimos.'];
        }
    } catch (PDOException $e) {
        error_log('BiblioFácil - erro ao consultar aluno: ' . $e->getMessage());
        $mensagem_busca = ['type' => 'error', 'title' => 'Não foi possível consultar o aluno.', 'text' => 'Tente novamente em instantes.'];
    }
}

$active_page = 'alunos';
$page_title = 'Alunos';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <p class="eyebrow">Cadastro e consulta</p>
  <h1 class="page-title">Alunos</h1>
  <p class="page-subtitle">Cadastre alunos e consulte sua situação de bloqueio por matrícula.</p>
</div>

<div class="alert-area">
  <?php if ($errors !== []): ?>
    <?php foreach ($errors as $message): ?>
      <?= render_alert('error', 'Não foi possível concluir.', $message) ?>
    <?php endforeach; ?>
  <?php elseif ($flash !== null): ?>
    <?= render_alert($flash['type'], $flash['title'], $flash['text']) ?>
  <?php endif; ?>
</div>

<section class="panel" aria-labelledby="cadastrar-aluno-titulo">
  <div class="panel-header">
    <h2 id="cadastrar-aluno-titulo" class="panel-title">Cadastrar aluno</h2>
    <p class="panel-subtitle">Campos com <span class="required">*</span> são obrigatórios.</p>
  </div>
  <div class="panel-body">
    <form action="alunos.php" method="post" class="form-grid" data-loading>
      <div class="field">
        <label class="field-label" for="nome">Nome *</label>
        <input class="input app-input" type="text" id="nome" name="nome" value="<?= e($old['nome']) ?>" placeholder="Ex.: Ana Beatriz Souza" required aria-required="true">
      </div>
      <div class="field">
        <label class="field-label" for="matricula">Matrícula *</label>
        <input class="input app-input" type="text" id="matricula" name="matricula" value="<?= e($old['matricula']) ?>" placeholder="Ex.: 202400112" required aria-required="true" aria-describedby="matricula-ajuda">
        <p id="matricula-ajuda" class="field-hint">Cada matrícula pode ser cadastrada apenas uma vez.</p>
      </div>
      <div class="field">
        <label class="field-label" for="email">E-mail *</label>
        <input class="input app-input" type="email" id="email" name="email" value="<?= e($old['email']) ?>" placeholder="Ex.: nome@aluno.uf.br" required aria-required="true">
      </div>
      <div class="form-actions form-actions-end">
        <button type="submit" class="btn btn-primary" data-loading-text="Salvando...">Cadastrar aluno</button>
        <button type="reset" class="btn btn-secondary">Limpar</button>
      </div>
    </form>
  </div>
</section>

<section class="panel" aria-labelledby="consultar-aluno-titulo">
  <div class="panel-header">
    <h2 id="consultar-aluno-titulo" class="panel-title">Consultar aluno</h2>
    <p class="panel-subtitle">Digite a matrícula para localizar o aluno.</p>
  </div>
  <div class="panel-body">
    <form action="alunos.php" method="get" class="search-form" data-loading>
      <label class="sr-only" for="matricula-busca">Matrícula do aluno</label>
      <input class="input app-input" type="search" id="matricula-busca" name="matricula" value="<?= e($matricula_busca) ?>" placeholder="Ex.: 202400112">
      <button type="submit" class="btn btn-primary" data-loading-text="Buscando...">Buscar</button>
      <?php if ($matricula_busca !== ''): ?>
        <a class="btn btn-secondary" href="alunos.php">Limpar</a>
      <?php endif; ?>
    </form>

    <?php if ($matricula_busca === ''): ?>
      <div class="empty-state"><strong>Digite a matrícula para consultar.</strong></div>
    <?php else: ?>
      <?php if ($mensagem_busca !== null): ?>
        <div class="alert-area"><?= render_alert($mensagem_busca['type'], $mensagem_busca['title'], $mensagem_busca['text']) ?></div>
      <?php endif; ?>

      <?php if ($resultado !== null): ?>
        <div class="student-card">
          <div class="student-card-head">
            <h3><?= e($resultado['nome']) ?></h3>
            <?php if (is_blocked($resultado['bloqueado_ate'] ?: null)): ?>
              <?= badge('Bloqueado até ' . format_date($resultado['bloqueado_ate']), 'warning') ?>
            <?php else: ?>
              <?= badge('Livre', 'success') ?>
            <?php endif; ?>
          </div>
          <dl class="detail-list">
            <div><dt>Matrícula</dt><dd><?= e($resultado['matricula']) ?></dd></div>
            <div><dt>E-mail</dt><dd><?= e($resultado['email']) ?></dd></div>
            <div><dt>Bloqueio</dt><dd><?= is_blocked($resultado['bloqueado_ate'] ?: null) ? 'Ativo até ' . format_date($resultado['bloqueado_ate']) : 'Sem bloqueio ativo' ?></dd></div>
          </dl>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
