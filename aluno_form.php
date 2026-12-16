<?php
declare(strict_types=1);

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

require_login();

$pdo = require __DIR__ . '/config/db.php';
$flash = get_flash();
$errors = [];

$id = isset($_GET['id']) ? (int) $_GET['id'] : (int) ($_POST['id'] ?? 0);
$isEdit = $id > 0;

$aluno = null;
if ($isEdit) {
    $stmt = $pdo->prepare('SELECT id, nome, matricula, email, telefone, curso FROM alunos WHERE id = :id AND removido_em IS NULL LIMIT 1');
    $stmt->execute([':id' => $id]);
    $aluno = $stmt->fetch() ?: null;
    if ($aluno === null) {
        set_flash('error', 'Aluno não encontrado.', 'O registro pode ter sido removido.');
        redirect('alunos.php');
    }
}

$old = [
    'nome' => $aluno['nome'] ?? '',
    'matricula' => $aluno['matricula'] ?? '',
    'email' => $aluno['email'] ?? '',
    'telefone' => $aluno['telefone'] ?? '',
    'curso' => $aluno['curso'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['nome'] = trim((string) ($_POST['nome'] ?? ''));
    $old['email'] = trim((string) ($_POST['email'] ?? ''));
    $old['telefone'] = trim((string) ($_POST['telefone'] ?? ''));
    $old['curso'] = trim((string) ($_POST['curso'] ?? ''));
    // matrícula só no cadastro (imutável depois)
    if (!$isEdit) {
        $old['matricula'] = trim((string) ($_POST['matricula'] ?? ''));
    }

    if ($old['nome'] === '') { $errors[] = 'Informe o nome.'; }
    if (!$isEdit && $old['matricula'] === '') { $errors[] = 'Informe a matrícula.'; }
    if ($old['email'] === '' || filter_var($old['email'], FILTER_VALIDATE_EMAIL) === false) { $errors[] = 'Informe um e-mail válido.'; }
    if ($old['telefone'] === '') { $errors[] = 'Informe o telefone.'; }
    if ($old['curso'] === '') { $errors[] = 'Informe o curso.'; }

    if ($errors === []) {
        try {
            if ($isEdit) {
                $stmt = $pdo->prepare(
                    'UPDATE alunos SET nome = :nome, email = :email, telefone = :telefone, curso = :curso
                     WHERE id = :id AND removido_em IS NULL'
                );
                $stmt->execute([
                    ':nome' => $old['nome'],
                    ':email' => $old['email'],
                    ':telefone' => $old['telefone'],
                    ':curso' => $old['curso'],
                    ':id' => $id,
                ]);
                set_flash('success', 'Aluno atualizado com sucesso.', 'As informações foram salvas.');
                redirect('aluno_detalhe.php?id=' . $id);
            } else {
                $check = $pdo->prepare('SELECT id FROM alunos WHERE matricula = :matricula LIMIT 1');
                $check->execute([':matricula' => $old['matricula']]);
                if ($check->fetch()) {
                    $errors[] = 'Já existe um aluno com esta matrícula.';
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO alunos (nome, matricula, email, telefone, curso, bloqueado_ate, removido_em)
                         VALUES (:nome, :matricula, :email, :telefone, :curso, NULL, NULL)'
                    );
                    $stmt->execute([
                        ':nome' => $old['nome'],
                        ':matricula' => $old['matricula'],
                        ':email' => $old['email'],
                        ':telefone' => $old['telefone'],
                        ':curso' => $old['curso'],
                    ]);
                    $novoId = (int) $pdo->lastInsertId();
                    set_flash('success', 'Aluno cadastrado com sucesso.', 'O aluno já pode ser localizado pela lista.');
                    redirect('aluno_detalhe.php?id=' . $novoId);
                }
            }
        } catch (PDOException $e) {
            error_log('BiblioFácil - erro ao salvar aluno: ' . $e->getMessage());
            $errors[] = 'Não foi possível salvar o aluno. Tente novamente.';
        }
    }
}

$active_page = 'alunos';
$page_title = $isEdit ? 'Editar aluno' : 'Novo aluno';
require __DIR__ . '/includes/header.php';
?>

<a class="back-link" href="<?= $isEdit ? 'aluno_detalhe.php?id=' . $id : 'alunos.php' ?>">
  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M15 19l-7-7 7-7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
  Voltar
</a>

<div class="page-header">
  <p class="eyebrow">Cadastro</p>
  <h1 class="page-title"><?= $isEdit ? 'Editar aluno' : 'Novo aluno' ?></h1>
  <p class="page-subtitle"><?= $isEdit ? 'Atualize as informações do aluno. A matrícula não pode ser alterada.' : 'Preencha os dados para cadastrar um novo aluno.' ?></p>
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

<section class="panel form-panel-narrow" aria-labelledby="form-aluno-titulo">
  <div class="panel-header">
    <h2 id="form-aluno-titulo" class="panel-title"><?= $isEdit ? 'Dados do aluno' : 'Dados do novo aluno' ?></h2>
    <p class="panel-subtitle">Campos com <span class="required">*</span> são obrigatórios.</p>
  </div>
  <div class="panel-body">
    <form action="aluno_form.php<?= $isEdit ? '?id=' . $id : '' ?>" method="post" class="form-grid" data-loading novalidate>
      <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= $id ?>">
      <?php endif; ?>
      <div class="field">
        <label class="field-label" for="nome">Nome <span class="required">*</span></label>
        <input class="input app-input" type="text" id="nome" name="nome" value="<?= e($old['nome']) ?>" placeholder="Ex.: Ana Beatriz Souza" required>
      </div>
      <div class="field">
        <label class="field-label" for="matricula">Matrícula <span class="required">*</span></label>
        <input class="input app-input" type="text" id="matricula" name="matricula" value="<?= e($old['matricula']) ?>" placeholder="Ex.: 202400112" <?= $isEdit ? 'readonly disabled' : 'required' ?> aria-describedby="matricula-ajuda">
        <p id="matricula-ajuda" class="field-hint"><?= $isEdit ? 'A matrícula é imutável após o cadastro.' : 'Informada manualmente. Não poderá ser alterada depois.' ?></p>
      </div>
      <div class="field">
        <label class="field-label" for="email">E-mail <span class="required">*</span></label>
        <input class="input app-input" type="email" id="email" name="email" value="<?= e($old['email']) ?>" placeholder="Ex.: nome@aluno.uf.br" required>
      </div>
      <div class="field">
        <label class="field-label" for="telefone">Telefone <span class="required">*</span></label>
        <input class="input app-input" type="text" id="telefone" name="telefone" value="<?= e($old['telefone']) ?>" placeholder="Ex.: (11) 90000-0000" required>
      </div>
      <div class="field">
        <label class="field-label" for="curso">Curso <span class="required">*</span></label>
        <input class="input app-input" type="text" id="curso" name="curso" value="<?= e($old['curso']) ?>" placeholder="Ex.: Pedagogia" required>
      </div>

      <div class="form-actions form-actions-end">
        <button type="submit" class="btn btn-primary" data-loading-text="Salvando..."><?= $isEdit ? 'Salvar alterações' : 'Cadastrar aluno' ?></button>
        <a class="btn btn-secondary" href="<?= $isEdit ? 'aluno_detalhe.php?id=' . $id : 'alunos.php' ?>">Cancelar</a>
      </div>
    </form>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
