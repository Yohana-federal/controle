<?php
declare(strict_types=1);

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

require_login();

$pdo = require __DIR__ . '/config/db.php';
$flash = get_flash();

$old = ['titulo' => '', 'autor' => '', 'quantidade' => '1'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = (string) ($_POST['acao'] ?? 'cadastrar');

    if ($acao === 'cadastrar') {
        $old = [
            'titulo' => trim((string) ($_POST['titulo'] ?? '')),
            'autor' => trim((string) ($_POST['autor'] ?? '')),
            'quantidade' => trim((string) ($_POST['quantidade'] ?? '1')),
        ];

        $quantidade = (int) $old['quantidade'];
        if ($old['titulo'] === '') {
            $errors[] = 'Informe o título.';
        }
        if ($old['autor'] === '') {
            $errors[] = 'Informe o autor.';
        }
        if ($quantidade < 1 || $quantidade > 20) {
            $errors[] = 'Informe uma quantidade válida (1 a 20 exemplares).';
        }

        if ($errors === []) {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare('INSERT INTO livros (titulo, autor, removido_em) VALUES (:titulo, :autor, NULL)');
                $stmt->execute([
                    ':titulo' => $old['titulo'],
                    ':autor' => $old['autor'],
                ]);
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
                            // Colisão de código (UNIQUE): tenta novamente.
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
                redirect('livros.php');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($e instanceof RuntimeException) {
                    $errors[] = $e->getMessage();
                } else {
                    error_log('BiblioFácil - erro ao cadastrar livro: ' . $e->getMessage());
                    $errors[] = 'Não foi possível cadastrar o livro. Tente novamente.';
                }
            }
        }
    } elseif ($acao === 'remover_exemplar') {
        $exemplarId = (int) ($_POST['exemplar_id'] ?? 0);
        if ($exemplarId <= 0) {
            $errors[] = 'Exemplar inválido.';
        } else {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    'SELECT e.id, e.removido_em
                     FROM exemplares e
                     WHERE e.id = :id
                     FOR UPDATE'
                );
                $stmt->execute([':id' => $exemplarId]);
                $ex = $stmt->fetch();

                if (!$ex) {
                    throw new RuntimeException('Exemplar não encontrado.');
                }
                if ($ex['removido_em'] !== null) {
                    throw new RuntimeException('Este exemplar já foi removido do catálogo.');
                }

                $ativoStmt = $pdo->prepare(
                    'SELECT COUNT(*) FROM emprestimos WHERE exemplar_id = :id AND data_devolucao IS NULL'
                );
                $ativoStmt->execute([':id' => $exemplarId]);
                if ((int) $ativoStmt->fetchColumn() > 0) {
                    throw new RuntimeException('Não é possível remover: este exemplar está emprestado no momento.');
                }

                $upd = $pdo->prepare('UPDATE exemplares SET removido_em = NOW() WHERE id = :id');
                $upd->execute([':id' => $exemplarId]);
                $pdo->commit();

                set_flash('success', 'Exemplar removido do catálogo.', 'O registro foi mantido para histórico.');
                redirect('livros.php');
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($e instanceof RuntimeException) {
                    $errors[] = $e->getMessage();
                } else {
                    error_log('BiblioFácil - erro ao remover exemplar: ' . $e->getMessage());
                    $errors[] = 'Não foi possível remover o exemplar. Tente novamente.';
                }
            }
        }
    }
}

$termo = trim((string) ($_GET['q'] ?? ''));

try {
    $sql = 'SELECT e.id, e.codigo, e.removido_em, l.titulo, l.autor,
                   EXISTS(
                       SELECT 1 FROM emprestimos em
                       WHERE em.exemplar_id = e.id AND em.data_devolucao IS NULL
                   ) AS emprestado_ativo
            FROM exemplares e
            JOIN livros l ON l.id = e.livro_id';
    $params = [];
    if ($termo !== '') {
        $sql .= ' WHERE (l.titulo LIKE :q OR l.autor LIKE :q2 OR e.codigo LIKE :q3)';
        $params[':q'] = '%' . $termo . '%';
        $params[':q2'] = '%' . $termo . '%';
        $params[':q3'] = '%' . $termo . '%';
    }
    $sql .= ' ORDER BY l.titulo ASC, e.codigo ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $exemplares = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('BiblioFácil - erro ao listar exemplares: ' . $e->getMessage());
    $exemplares = [];
    $errors[] = 'Não foi possível carregar os livros. Tente novamente.';
}

$active_page = 'livros';
$page_title = 'Livros';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <p class="eyebrow">Cadastro e consulta</p>
  <h1 class="page-title">Livros</h1>
  <p class="page-subtitle">Cadastre títulos com exemplares e consulte a disponibilidade por código.</p>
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
    <h2 id="cadastrar-livro-titulo" class="panel-title">Cadastrar livro (título)</h2>
    <p class="panel-subtitle">Informe o título, autor e a quantidade de exemplares. Os códigos são gerados automaticamente.</p>
  </div>
  <div class="panel-body">
    <form action="livros.php" method="post" class="form-grid" data-loading novalidate>
      <input type="hidden" name="acao" value="cadastrar">
      <div class="field">
        <label class="field-label" for="titulo">Título *</label>
        <input class="input app-input" type="text" id="titulo" name="titulo" value="<?= e($old['titulo']) ?>" placeholder="Ex.: Dom Casmurro" required maxlength="200">
      </div>
      <div class="field">
        <label class="field-label" for="autor">Autor *</label>
        <input class="input app-input" type="text" id="autor" name="autor" value="<?= e($old['autor']) ?>" placeholder="Ex.: Machado de Assis" required maxlength="120">
      </div>
      <div class="field">
        <label class="field-label" for="quantidade">Quantidade de exemplares *</label>
        <input class="input app-input" type="number" id="quantidade" name="quantidade" value="<?= e($old['quantidade']) ?>" min="1" max="20" required>
        <p class="field-hint">Cada exemplar receberá um código único gerado pelo sistema.</p>
      </div>
      <div class="form-actions form-actions-end">
        <button type="submit" class="btn btn-primary" data-loading-text="Salvando...">Cadastrar livro</button>
        <button type="reset" class="btn btn-secondary">Limpar</button>
      </div>
    </form>
  </div>
</section>

<section class="panel" aria-labelledby="lista-livros-titulo">
  <div class="panel-header panel-header-row">
    <div>
      <h2 id="lista-livros-titulo" class="panel-title">Exemplares no catálogo</h2>
      <p class="panel-subtitle">Busque por título, autor ou código do exemplar.</p>
    </div>
    <form action="livros.php" method="get" class="search-form" data-loading>
      <label class="sr-only" for="busca-livros">Buscar livro</label>
      <input class="input app-input" type="search" id="busca-livros" name="q" value="<?= e($termo) ?>" placeholder="Título, autor ou código">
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

    <?php if ($exemplares === []): ?>
      <div class="empty-state">
        <strong><?= $termo !== '' ? 'Nenhum exemplar encontrado para "' . e($termo) . '".' : 'Nenhum exemplar cadastrado. Cadastre o primeiro livro acima.' ?></strong>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Título</th>
              <th scope="col">Autor</th>
              <th scope="col">Código</th>
              <th scope="col">Status</th>
              <th scope="col">Ação</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($exemplares as $ex): ?>
              <?php
                $removido = $ex['removido_em'] !== null;
                $emprestado = (int) $ex['emprestado_ativo'] === 1;
              ?>
              <tr>
                <td><?= e($ex['titulo']) ?></td>
                <td><?= e($ex['autor']) ?></td>
                <td><code><?= e($ex['codigo']) ?></code></td>
                <td>
                  <?php if ($removido): ?>
                    <?= badge('Removido do catálogo', 'error') ?>
                  <?php elseif ($emprestado): ?>
                    <?= badge('Emprestado', 'info') ?>
                  <?php else: ?>
                    <?= badge('Disponível', 'success') ?>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!$removido && !$emprestado): ?>
                    <form action="livros.php" method="post" class="inline-form" data-loading onsubmit="return confirm('Remover este exemplar do catálogo? O registro será mantido para histórico.');">
                      <input type="hidden" name="acao" value="remover_exemplar">
                      <input type="hidden" name="exemplar_id" value="<?= (int) $ex['id'] ?>">
                      <button type="submit" class="btn btn-secondary btn-sm" data-loading-text="Removendo...">Remover</button>
                    </form>
                  <?php elseif ($removido): ?>
                    <span class="muted">—</span>
                  <?php else: ?>
                    <span class="muted">Indisponível (emprestado)</span>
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
