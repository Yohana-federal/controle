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

$livro = null;
if ($isEdit) {
    $stmt = $pdo->prepare('SELECT id, titulo, autor FROM livros WHERE id = :id AND removido_em IS NULL LIMIT 1');
    $stmt->execute([':id' => $id]);
    $livro = $stmt->fetch() ?: null;
    if ($livro === null) {
        set_flash('error', 'Livro não encontrado.', 'O registro pode ter sido removido.');
        redirect('livros.php');
    }
}

$old = [
    'titulo' => $livro['titulo'] ?? '',
    'autor' => $livro['autor'] ?? '',
    'quantidade' => '1',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['titulo'] = trim((string) ($_POST['titulo'] ?? ''));
    $old['autor'] = trim((string) ($_POST['autor'] ?? ''));
    $old['quantidade'] = trim((string) ($_POST['quantidade'] ?? '1'));

    if ($old['titulo'] === '') {
        $errors[] = 'Informe o título.';
    }
    if ($old['autor'] === '') {
        $errors[] = 'Informe o autor.';
    }

    $quantidade = (int) $old['quantidade'];
    if (!$isEdit && ($quantidade < 1 || $quantidade > 20)) {
        $errors[] = 'Informe uma quantidade válida (1 a 20 exemplares).';
    }

    if ($errors === []) {
        try {
            if ($isEdit) {
                $stmt = $pdo->prepare('UPDATE livros SET titulo = :titulo, autor = :autor WHERE id = :id AND removido_em IS NULL');
                $stmt->execute([
                    ':titulo' => $old['titulo'],
                    ':autor' => $old['autor'],
                    ':id' => $id,
                ]);
                set_flash('success', 'Livro atualizado com sucesso.', 'As informações foram salvas.');
                redirect('livro_detalhe.php?id=' . $id);
            } else {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('INSERT INTO livros (titulo, autor, removido_em) VALUES (:titulo, :autor, NULL)');
                $stmt->execute([':titulo' => $old['titulo'], ':autor' => $old['autor']]);
                $livroId = (int) $pdo->lastInsertId();

                $codigos = [];
                $insertEx = $pdo->prepare('INSERT INTO exemplares (livro_id, codigo, removido_em) VALUES (:livro_id, :codigo, NULL)');
                for ($i = 0; $i < $quantidade; $i++) {
                    $ok = false;
                    for ($tentativa = 0; $tentativa < 10; $tentativa++) {
                        $codigo = generate_exemplar_code(8);
                        try {
                            $insertEx->execute([':livro_id' => $livroId, ':codigo' => $codigo]);
                            $codigos[] = $codigo;
                            $ok = true;
                            break;
                        } catch (PDOException $e) {
                            if ($e->getCode() !== '23000') {
                                throw $e;
                            }
                        }
                    }
                    if (!$ok) {
                        throw new RuntimeException('Não foi possível gerar um código único para o exemplar. Tente novamente.');
                    }
                }

                $pdo->commit();
                set_flash('success', 'Livro cadastrado com sucesso.', 'Exemplares gerados: ' . implode(', ', $codigos) . '.');
                redirect('livro_detalhe.php?id=' . $livroId);
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof RuntimeException) {
                $errors[] = $e->getMessage();
            } else {
                error_log('BiblioFácil - erro ao salvar livro: ' . $e->getMessage());
                $errors[] = 'Não foi possível salvar o livro. Tente novamente.';
            }
        }
    }
}

$active_page = 'livros';
$page_title = $isEdit ? 'Editar livro' : 'Novo livro';
require __DIR__ . '/includes/header.php';
?>

<a class="back-link" href="<?= $isEdit ? 'livro_detalhe.php?id=' . $id : 'livros.php' ?>">
  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M15 19l-7-7 7-7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
  Voltar
</a>

<div class="page-header">
  <p class="eyebrow">Cadastro</p>
  <h1 class="page-title"><?= $isEdit ? 'Editar livro' : 'Novo livro' ?></h1>
  <p class="page-subtitle"><?= $isEdit ? 'Atualize as informações do título.' : 'Cadastre um novo título e gere os exemplares automaticamente.' ?></p>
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

<section class="panel form-panel-narrow" aria-labelledby="form-livro-titulo">
  <div class="panel-header">
    <h2 id="form-livro-titulo" class="panel-title"><?= $isEdit ? 'Dados do livro' : 'Dados do novo livro' ?></h2>
    <p class="panel-subtitle">Campos com <span class="required">*</span> são obrigatórios.</p>
  </div>
  <div class="panel-body">
    <form action="livro_form.php<?= $isEdit ? '?id=' . $id : '' ?>" method="post" class="form-grid" data-loading novalidate>
      <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= $id ?>">
      <?php endif; ?>
      <div class="field">
        <label class="field-label" for="titulo">Título <span class="required">*</span></label>
        <input class="input app-input" type="text" id="titulo" name="titulo" value="<?= e($old['titulo']) ?>" placeholder="Ex.: Dom Casmurro" required maxlength="200">
      </div>
      <div class="field">
        <label class="field-label" for="autor">Autor <span class="required">*</span></label>
        <input class="input app-input" type="text" id="autor" name="autor" value="<?= e($old['autor']) ?>" placeholder="Ex.: Machado de Assis" required maxlength="120">
      </div>
      <?php if (!$isEdit): ?>
        <div class="field">
          <label class="field-label" for="quantidade">Quantidade de exemplares <span class="required">*</span></label>
          <input class="input app-input" type="number" id="quantidade" name="quantidade" value="<?= e($old['quantidade']) ?>" min="1" max="20" required>
          <p class="field-hint">Cada exemplar receberá um código único gerado pelo sistema.</p>
        </div>
      <?php else: ?>
        <div class="field">
          <span class="field-label">Exemplares</span>
          <p class="field-hint">Os exemplares existentes são gerenciados na tela de detalhes do livro.</p>
        </div>
      <?php endif; ?>

      <div class="form-actions form-actions-end">
        <button type="submit" class="btn btn-primary" data-loading-text="Salvando..."><?= $isEdit ? 'Salvar alterações' : 'Cadastrar livro' ?></button>
        <a class="btn btn-secondary" href="<?= $isEdit ? 'livro_detalhe.php?id=' . $id : 'livros.php' ?>">Cancelar</a>
      </div>
    </form>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
