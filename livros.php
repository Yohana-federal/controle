<?php
declare(strict_types=1);

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

require_login();

$pdo = require __DIR__ . '/config/db.php';
$flash = get_flash();
$errors = [];

// Exclusão (soft delete) do livro
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'excluir') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id <= 0) {
        $errors[] = 'Livro inválido.';
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT id, titulo, removido_em FROM livros WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $id]);
            $livro = $stmt->fetch();
            if (!$livro) {
                throw new RuntimeException('Livro não encontrado.');
            }
            if ($livro['removido_em'] !== null) {
                throw new RuntimeException('Este livro já foi removido.');
            }

            // Bloqueia exclusão se houver exemplar emprestado (ativo)
            $ativoStmt = $pdo->prepare(
                'SELECT COUNT(*) FROM emprestimos em
                 JOIN exemplares ex ON ex.id = em.exemplar_id
                 WHERE ex.livro_id = :id AND em.data_devolucao IS NULL'
            );
            $ativoStmt->execute([':id' => $id]);
            if ((int) $ativoStmt->fetchColumn() > 0) {
                throw new RuntimeException('Não é possível excluir: há exemplar deste livro emprestado no momento.');
            }

            $pdo->prepare('UPDATE livros SET removido_em = NOW() WHERE id = :id')->execute([':id' => $id]);
            // Remove também os exemplares do catálogo (soft delete) para manter consistência
            $pdo->prepare('UPDATE exemplares SET removido_em = NOW() WHERE livro_id = :id AND removido_em IS NULL')->execute([':id' => $id]);

            $pdo->commit();
            set_flash('success', 'Livro excluído com sucesso.', 'O registro foi removido do cadastro.');
            redirect('livros.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof RuntimeException) {
                $errors[] = $e->getMessage();
            } else {
                error_log('BiblioFácil - erro ao excluir livro: ' . $e->getMessage());
                $errors[] = 'Não foi possível excluir o livro. Tente novamente.';
            }
        }
    }
}

$termo = trim((string) ($_GET['q'] ?? ''));

try {
    $sql = 'SELECT l.id, l.titulo, l.autor, l.removido_em, l.criado_em,
                   COUNT(e.id) AS total_exemplares,
                   SUM(CASE WHEN e.removido_em IS NULL AND NOT EXISTS (
                        SELECT 1 FROM emprestimos em WHERE em.exemplar_id = e.id AND em.data_devolucao IS NULL
                   ) THEN 1 ELSE 0 END) AS disponiveis,
                   SUM(CASE WHEN e.removido_em IS NULL AND EXISTS (
                        SELECT 1 FROM emprestimos em WHERE em.exemplar_id = e.id AND em.data_devolucao IS NULL
                   ) THEN 1 ELSE 0 END) AS emprestados
            FROM livros l
            LEFT JOIN exemplares e ON e.livro_id = l.id AND e.removido_em IS NULL
            WHERE l.removido_em IS NULL';
    $params = [];
    if ($termo !== '') {
        $sql .= ' AND (l.titulo LIKE :q OR l.autor LIKE :q2)';
        $params[':q'] = '%' . $termo . '%';
        $params[':q2'] = '%' . $termo . '%';
    }
    $sql .= ' GROUP BY l.id, l.titulo, l.autor, l.removido_em, l.criado_em
              ORDER BY l.titulo ASC, l.id ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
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

<div class="page-header-row">
  <div class="page-header">
    <p class="eyebrow">Cadastro</p>
    <h1 class="page-title">Livros</h1>
    <p class="page-subtitle">Gerencie o cadastro de livros. Clique em um livro para ver os detalhes.</p>
  </div>
  <div class="page-header-actions">
    <a class="btn btn-primary" href="livro_form.php">Novo livro</a>
  </div>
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

<section class="panel" aria-labelledby="lista-livros-titulo">
  <div class="panel-header panel-header-row">
    <div>
      <h2 id="lista-livros-titulo" class="panel-title">Lista de livros</h2>
      <p class="panel-subtitle">Busque por título ou autor.</p>
    </div>
    <form action="livros.php" method="get" class="search-form" data-loading>
      <label class="sr-only" for="busca-livros">Buscar livro</label>
      <input class="input app-input" type="search" id="busca-livros" name="q" value="<?= e($termo) ?>" placeholder="Título ou autor">
      <button type="submit" class="btn btn-primary" data-loading-text="Buscando...">Buscar</button>
      <?php if ($termo !== ''): ?>
        <a class="btn btn-secondary" href="livros.php">Limpar</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="panel-body">
    <?php if ($termo !== ''): ?>
      <?= render_alert('info', 'Exibindo resultados para: ' . $termo, '') ?>
    <?php endif; ?>

    <?php if ($livros === []): ?>
      <div class="empty-state">
        <strong><?= $termo !== '' ? 'Nenhum livro encontrado para "' . e($termo) . '".' : 'Nenhum livro cadastrado.' ?></strong>
        <p><?= $termo !== '' ? 'Tente outro termo ou limpe a busca.' : 'Clique em "Novo livro" para cadastrar o primeiro título.' ?></p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Título</th>
              <th scope="col">Autor</th>
              <th scope="col">Exemplares</th>
              <th scope="col">Disponibilidade</th>
              <th scope="col" class="col-actions">Ações</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($livros as $livro): ?>
              <?php
                $total = (int) ($livro['total_exemplares'] ?? 0);
                $disp = (int) ($livro['disponiveis'] ?? 0);
                $emp = (int) ($livro['emprestados'] ?? 0);
              ?>
              <tr>
                <td>
                  <a class="list-item-link" href="livro_detalhe.php?id=<?= (int) $livro['id'] ?>"><?= e($livro['titulo']) ?></a>
                </td>
                <td><?= e($livro['autor']) ?></td>
                <td><?= $total ?></td>
                <td>
                  <?php if ($total === 0): ?>
                    <?= badge('Sem exemplares', 'warning') ?>
                  <?php elseif ($disp > 0): ?>
                    <?= badge($disp . ' disponível(is)', 'success') ?>
                  <?php else: ?>
                    <?= badge('Todos emprestados', 'info') ?>
                  <?php endif; ?>
                  <?php if ($emp > 0): ?>
                    <span class="muted" style="margin-left:6px;"><?= $emp ?> emprestado(s)</span>
                  <?php endif; ?>
                </td>
                <td class="col-actions">
                  <div class="icon-actions">
                    <a class="icon-action" href="livro_form.php?id=<?= (int) $livro['id'] ?>" title="Editar" aria-label="Editar <?= e($livro['titulo']) ?>">
                      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                    <form action="livros.php" method="post" class="inline-form" data-confirm="Excluir o livro &quot;<?= e($livro['titulo']) ?>&quot;? Esta ação removerá o livro do cadastro.">
                      <input type="hidden" name="acao" value="excluir">
                      <input type="hidden" name="id" value="<?= (int) $livro['id'] ?>">
                      <button type="submit" class="icon-action icon-action-danger" title="Excluir" aria-label="Excluir <?= e($livro['titulo']) ?>">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M9 7V5h6v2M6 7l1 13h10l1-13M10 11v6m4-6v6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                      </button>
                    </form>
                  </div>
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
