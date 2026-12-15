<?php
declare(strict_types=1);

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

require_login();

$pdo = require __DIR__ . '/config/db.php';
$flash = get_flash();

$old = ['titulo' => '', 'autor' => '', 'isbn' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = [
        'titulo' => trim((string) ($_POST['titulo'] ?? '')),
        'autor' => trim((string) ($_POST['autor'] ?? '')),
        'isbn' => trim((string) ($_POST['isbn'] ?? '')),
    ];

    if ($old['titulo'] === '') {
        $errors[] = 'Informe o título.';
    }
    if ($old['autor'] === '') {
        $errors[] = 'Informe o autor.';
    }

    $isbn_digits = preg_replace('/\D/', '', $old['isbn']) ?? '';
    if ($old['isbn'] !== '' && !in_array(strlen($isbn_digits), [10, 13], true)) {
        $errors[] = 'Informe um ISBN válido (10 ou 13 dígitos).';
    }

    if ($errors === []) {
        try {
            $stmt = $pdo->prepare('INSERT INTO livros (titulo, autor, isbn, disponivel) VALUES (:titulo, :autor, :isbn, 1)');
            $stmt->execute([
                ':titulo' => $old['titulo'],
                ':autor' => $old['autor'],
                ':isbn' => $old['isbn'] !== '' ? $old['isbn'] : null,
            ]);
            set_flash('success', 'Livro cadastrado com sucesso.', 'O livro já aparece como disponível na listagem.');
            redirect('livros.php');
        } catch (PDOException $e) {
            error_log('BiblioFácil - erro ao cadastrar livro: ' . $e->getMessage());
            $errors[] = 'Não foi possível cadastrar o livro. Tente novamente.';
        }
    }
}

$termo = trim((string) ($_GET['q'] ?? ''));

try {
    if ($termo !== '') {
        $stmt = $pdo->prepare('SELECT id, titulo, autor, isbn, disponivel FROM livros WHERE titulo LIKE :q OR autor LIKE :q OR isbn LIKE :q ORDER BY titulo ASC');
        $stmt->execute([':q' => '%' . $termo . '%']);
    } else {
        $stmt = $pdo->query('SELECT id, titulo, autor, isbn, disponivel FROM livros ORDER BY titulo ASC');
    }
    $livros = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('BiblioFácil - erro ao listar livros: ' . $e->getMessage());
    $livros = [];
    $errors[] = 'Não foi possível carregar os livros. Tente novamente.';
}

$active_page = 'livros';
$page_title = 'Livros';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <p class="eyebrow">Cadastro e consulta</p>
  <h1 class="page-title">Livros</h1>
  <p class="page-subtitle">Cadastre novos livros e consulte sua disponibilidade.</p>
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

<section class="panel" aria-labelledby="cadastrar-livro-titulo">
  <div class="panel-header">
    <h2 id="cadastrar-livro-titulo" class="panel-title">Cadastrar livro</h2>
    <p class="panel-subtitle">Campos com <span class="required">*</span> são obrigatórios.</p>
  </div>
  <div class="panel-body">
    <form action="livros.php" method="post" class="form-grid" id="form-cadastro-livro" data-loading data-validate-livro novalidate>
      <div class="field">
        <label class="field-label" for="titulo">Título *</label>
        <input class="input app-input" type="text" id="titulo" name="titulo" value="<?= e($old['titulo']) ?>" placeholder="Ex.: Dom Casmurro" required aria-required="true" aria-describedby="titulo-erro" maxlength="150" autocomplete="off">
        <p id="titulo-erro" class="field-error" aria-live="polite"></p>
      </div>
      <div class="field">
        <label class="field-label" for="autor">Autor *</label>
        <input class="input app-input" type="text" id="autor" name="autor" value="<?= e($old['autor']) ?>" placeholder="Ex.: Machado de Assis" required aria-required="true" aria-describedby="autor-erro" maxlength="120" autocomplete="off">
        <p id="autor-erro" class="field-error" aria-live="polite"></p>
      </div>
      <div class="field">
        <label class="field-label" for="isbn">ISBN <span class="field-optional">(opcional)</span></label>
        <input class="input app-input" type="text" id="isbn" name="isbn" value="<?= e($old['isbn']) ?>" placeholder="Ex.: 978-85-359-0277-8" aria-describedby="isbn-ajuda isbn-erro isbn-contador" inputmode="numeric" maxlength="17" autocomplete="off">
        <div class="field-meta-row">
          <p id="isbn-ajuda" class="field-hint">Opcional. Use 10 ou 13 dígitos (hifens são aceitos).</p>
          <p id="isbn-contador" class="field-counter" aria-live="polite">0 dígitos</p>
        </div>
        <p id="isbn-erro" class="field-error" aria-live="polite"></p>
      </div>
      <div class="form-actions form-actions-end">
        <button type="submit" class="btn btn-primary" data-loading-text="Salvando...">Cadastrar livro</button>
        <button type="reset" class="btn btn-secondary" id="btn-limpar-livro">Limpar</button>
      </div>
    </form>
  </div>
</section>

<section class="panel" aria-labelledby="lista-livros-titulo">
  <div class="panel-header panel-header-row">
    <div>
      <h2 id="lista-livros-titulo" class="panel-title">Lista de livros</h2>
      <p class="panel-subtitle">Status atualizado após empréstimos e devoluções.</p>
    </div>
    <form action="livros.php" method="get" class="search-form" data-loading>
      <label class="sr-only" for="busca-livros">Buscar livro</label>
      <input class="input app-input" type="search" id="busca-livros" name="q" value="<?= e($termo) ?>" placeholder="Título, autor ou ISBN">
      <button type="submit" class="btn btn-primary" data-loading-text="Buscando...">Buscar</button>
      <?php if ($termo !== ''): ?>
        <a class="btn btn-secondary" href="livros.php">Limpar busca</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="panel-body">
    <?php if ($termo !== ''): ?>
      <?= render_alert('info', 'Exibindo resultados para: ' . $termo, '') ?>
    <?php endif; ?>

    <?php if ($livros === []): ?>
      <div class="empty-state">
        <strong><?= $termo !== '' ? 'Nenhum livro encontrado para "' . e($termo) . '".' : 'Nenhum livro cadastrado. Cadastre o primeiro livro acima.' ?></strong>
        <?php if ($termo !== ''): ?>
          <p><a class="btn btn-secondary btn-sm" href="livros.php">Limpar busca</a></p>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Título</th>
              <th scope="col">Autor</th>
              <th scope="col">ISBN</th>
              <th scope="col">Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($livros as $livro): ?>
              <tr>
                <td><?= e($livro['titulo']) ?></td>
                <td><?= e($livro['autor']) ?></td>
                <td><?= $livro['isbn'] !== null && $livro['isbn'] !== '' ? e($livro['isbn']) : '—' ?></td>
                <td>
                  <?php if ((int) $livro['disponivel'] === 1): ?>
                    <?= badge('Disponível', 'success') ?>
                  <?php else: ?>
                    <?= badge('Emprestado', 'info') ?>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
