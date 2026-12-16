<?php
declare(strict_types=1);

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

require_login();

$pdo = require __DIR__ . '/config/db.php';
$flash = get_flash();
$errors = [];

// Links antigos (abas) continuam funcionando
$aba = (string) ($_GET['aba'] ?? '');
if ($aba === 'novo') {
    redirect('emprestimo_realizar.php');
}

// Exclusão do empréstimo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'excluir') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id <= 0) {
        $errors[] = 'Empréstimo inválido.';
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'SELECT em.id, em.data_devolucao, ex.codigo
                 FROM emprestimos em
                 JOIN exemplares ex ON ex.id = em.exemplar_id
                 WHERE em.id = :id FOR UPDATE'
            );
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch();

            if (!$row) {
                throw new RuntimeException('Empréstimo não encontrado.');
            }

            $pdo->prepare('DELETE FROM emprestimos WHERE id = :id')->execute([':id' => $id]);
            $pdo->commit();

            $detalhe = $row['data_devolucao'] === null
                ? 'O exemplar ' . $row['codigo'] . ' voltou a ficar disponível.'
                : 'O registro histórico foi removido.';
            set_flash('success', 'Empréstimo excluído com sucesso.', $detalhe);
            redirect('emprestimos.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Não foi possível excluir o empréstimo. Tente novamente.';
            if (!($e instanceof RuntimeException)) {
                error_log('BiblioFácil - erro ao excluir empréstimo: ' . $e->getMessage());
            }
        }
    }
}

$termo = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? 'todos');
if (!in_array($status, ['todos', 'ativos', 'devolvidos'], true)) {
    $status = 'todos';
}

try {
    $sql = 'SELECT em.id, em.data_emprestimo, em.data_prevista, em.data_devolucao, em.renovacoes_qtd,
                   a.nome AS aluno_nome, a.matricula,
                   l.titulo AS livro_titulo, l.autor AS livro_autor, ex.codigo
            FROM emprestimos em
            JOIN alunos a ON a.id = em.aluno_id
            JOIN exemplares ex ON ex.id = em.exemplar_id
            JOIN livros l ON l.id = ex.livro_id
            WHERE 1 = 1';
    $params = [];

    if ($termo !== '') {
        $sql .= ' AND (a.nome LIKE :q OR a.matricula LIKE :q2 OR l.titulo LIKE :q3 OR ex.codigo LIKE :q4)';
        $like = '%' . $termo . '%';
        $params[':q'] = $like;
        $params[':q2'] = $like;
        $params[':q3'] = $like;
        $params[':q4'] = $like;
    }
    if ($status === 'ativos') {
        $sql .= ' AND em.data_devolucao IS NULL';
    } elseif ($status === 'devolvidos') {
        $sql .= ' AND em.data_devolucao IS NOT NULL';
    }

    $sql .= ' ORDER BY (em.data_devolucao IS NULL) DESC, em.data_prevista ASC, em.id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $emprestimos = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('BiblioFácil - erro ao listar empréstimos: ' . $e->getMessage());
    $emprestimos = [];
    $errors[] = 'Não foi possível carregar os empréstimos. Tente novamente.';
}

$active_page = 'emprestimos';
$page_title = 'Empréstimos';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header-row">
  <div class="page-header">
    <p class="eyebrow">Cadastro</p>
    <h1 class="page-title">Empréstimos</h1>
    <p class="page-subtitle">Gerencie os empréstimos realizados. Clique em um item para ver os detalhes.</p>
  </div>
  <div class="page-header-actions">
    <a class="btn btn-primary" href="emprestimo_realizar.php">Novo empréstimo realizado</a>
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

<section class="panel" aria-labelledby="lista-emprestimos-titulo">
  <div class="panel-header panel-header-row">
    <div>
      <h2 id="lista-emprestimos-titulo" class="panel-title">Lista de empréstimos</h2>
      <p class="panel-subtitle">Busque por aluno, matrícula, livro ou código do exemplar.</p>
    </div>
    <form action="emprestimos.php" method="get" class="search-form" data-loading>
      <label class="sr-only" for="busca-emprestimos">Buscar empréstimo</label>
      <input class="input app-input" type="search" id="busca-emprestimos" name="q" value="<?= e($termo) ?>" placeholder="Aluno, matrícula, livro ou código">
      <label class="sr-only" for="status-emprestimos">Status</label>
      <select class="input app-input" id="status-emprestimos" name="status" style="max-width:170px;">
        <option value="todos"<?= $status === 'todos' ? ' selected' : '' ?>>Todos</option>
        <option value="ativos"<?= $status === 'ativos' ? ' selected' : '' ?>>Ativos</option>
        <option value="devolvidos"<?= $status === 'devolvidos' ? ' selected' : '' ?>>Devolvidos</option>
      </select>
      <button type="submit" class="btn btn-primary" data-loading-text="Buscando...">Buscar</button>
      <?php if ($termo !== '' || $status !== 'todos'): ?>
        <a class="btn btn-secondary" href="emprestimos.php">Limpar</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="panel-body">
    <?php if ($emprestimos === []): ?>
      <div class="empty-state">
        <strong><?= $termo !== '' || $status !== 'todos' ? 'Nenhum empréstimo encontrado para os filtros informados.' : 'Nenhum empréstimo realizado.' ?></strong>
        <p>Clique em “Novo empréstimo realizado” para registrar o primeiro empréstimo.</p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Empréstimo</th>
              <th scope="col">Aluno</th>
              <th scope="col">Livro / Código</th>
              <th scope="col">Emprestado em</th>
              <th scope="col">Prevista</th>
              <th scope="col">Devolução</th>
              <th scope="col">Renovações</th>
              <th scope="col">Status</th>
              <th scope="col" class="col-actions">Ações</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($emprestimos as $item): ?>
              <?php
                $ativo = $item['data_devolucao'] === null;
                $atrasado = $ativo && today() > $item['data_prevista'];
                $com_atraso = !$ativo && $item['data_devolucao'] > $item['data_prevista'];
              ?>
              <tr>
                <td>
                  <a class="list-item-link" href="emprestimo_detalhe.php?id=<?= (int) $item['id'] ?>">Empréstimo #<?= (int) $item['id'] ?></a>
                </td>
                <td>
                  <strong><?= e($item['aluno_nome']) ?></strong><br>
                  <span class="muted"><?= e($item['matricula']) ?></span>
                </td>
                <td>
                  <?= e($item['livro_titulo']) ?><br>
                  <span class="muted"><code><?= e($item['codigo']) ?></code></span>
                </td>
                <td><?= e(format_date($item['data_emprestimo'])) ?></td>
                <td><?= e(format_date($item['data_prevista'])) ?></td>
                <td><?= $ativo ? '<span class="muted">Em aberto</span>' : e(format_date($item['data_devolucao'])) ?></td>
                <td><?= (int) $item['renovacoes_qtd'] ?>/3</td>
                <td>
                  <?php if ($ativo): ?>
                    <?php if ($atrasado): ?>
                      <?= badge('Atrasado', 'error') ?>
                    <?php else: ?>
                      <?= badge('Ativo', 'success') ?>
                    <?php endif; ?>
                  <?php else: ?>
                    <?php if ($com_atraso): ?>
                      <?= badge('Devolvido com atraso', 'warning') ?>
                    <?php else: ?>
                      <?= badge('Devolvido no prazo', 'info') ?>
                    <?php endif; ?>
                  <?php endif; ?>
                </td>
                <td class="col-actions">
                  <div class="icon-actions">
                    <a class="icon-action" href="emprestimo_form.php?id=<?= (int) $item['id'] ?>" title="Editar" aria-label="Editar empréstimo #<?= (int) $item['id'] ?>">
                      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                    <form action="emprestimos.php" method="post" class="inline-form" data-confirm="Excluir o empréstimo #<?= (int) $item['id'] ?>? O registro será removido.">
                      <input type="hidden" name="acao" value="excluir">
                      <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                      <button type="submit" class="icon-action icon-action-danger" title="Excluir" aria-label="Excluir empréstimo #<?= (int) $item['id'] ?>">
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
