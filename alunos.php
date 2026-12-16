<?php
declare(strict_types=1);

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

require_login();

$pdo = require __DIR__ . '/config/db.php';
$flash = get_flash();
$errors = [];

// Exclusão (soft delete) do aluno
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'excluir') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id <= 0) {
        $errors[] = 'Aluno inválido.';
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT id, nome, removido_em FROM alunos WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $id]);
            $aluno = $stmt->fetch();
            if (!$aluno) {
                throw new RuntimeException('Aluno não encontrado.');
            }
            if ($aluno['removido_em'] !== null) {
                throw new RuntimeException('Este aluno já foi removido.');
            }

            $ativoStmt = $pdo->prepare('SELECT COUNT(*) FROM emprestimos WHERE aluno_id = :id AND data_devolucao IS NULL');
            $ativoStmt->execute([':id' => $id]);
            if ((int) $ativoStmt->fetchColumn() > 0) {
                throw new RuntimeException('Não é possível excluir: o aluno possui empréstimo ativo.');
            }

            $pdo->prepare('UPDATE alunos SET removido_em = NOW() WHERE id = :id')->execute([':id' => $id]);
            $pdo->commit();
            set_flash('success', 'Aluno excluído com sucesso.', 'O registro foi removido do cadastro.');
            redirect('alunos.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e instanceof RuntimeException ? $e->getMessage() : 'Não foi possível excluir o aluno. Tente novamente.';
            if (!($e instanceof RuntimeException)) {
                error_log('BiblioFácil - erro ao excluir aluno: ' . $e->getMessage());
            }
        }
    }
}

$termo = trim((string) ($_GET['q'] ?? ''));

try {
    $sql = 'SELECT a.id, a.nome, a.matricula, a.email, a.telefone, a.curso, a.bloqueado_ate,
                   (SELECT COUNT(*) FROM emprestimos em WHERE em.aluno_id = a.id AND em.data_devolucao IS NULL) AS ativos
            FROM alunos a
            WHERE a.removido_em IS NULL';
    $params = [];
    if ($termo !== '') {
        $sql .= ' AND (a.nome LIKE :q OR a.matricula LIKE :q2 OR a.email LIKE :q3)';
        $params[':q'] = '%' . $termo . '%';
        $params[':q2'] = '%' . $termo . '%';
        $params[':q3'] = '%' . $termo . '%';
    }
    $sql .= ' ORDER BY a.nome ASC, a.id ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $alunos = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('BiblioFácil - erro ao listar alunos: ' . $e->getMessage());
    $alunos = [];
    $errors[] = 'Não foi possível carregar os alunos. Tente novamente.';
}

$active_page = 'alunos';
$page_title = 'Alunos';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header-row">
  <div class="page-header">
    <p class="eyebrow">Cadastro</p>
    <h1 class="page-title">Alunos</h1>
    <p class="page-subtitle">Gerencie o cadastro de alunos. Clique em um aluno para ver os detalhes.</p>
  </div>
  <div class="page-header-actions">
    <a class="btn btn-primary" href="aluno_form.php">Novo aluno</a>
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

<section class="panel" aria-labelledby="lista-alunos-titulo">
  <div class="panel-header panel-header-row">
    <div>
      <h2 id="lista-alunos-titulo" class="panel-title">Lista de alunos</h2>
      <p class="panel-subtitle">Busque por nome, matrícula ou e-mail.</p>
    </div>
    <form action="alunos.php" method="get" class="search-form" data-loading>
      <label class="sr-only" for="busca-alunos">Buscar aluno</label>
      <input class="input app-input" type="search" id="busca-alunos" name="q" value="<?= e($termo) ?>" placeholder="Nome, matrícula ou e-mail">
      <button type="submit" class="btn btn-primary" data-loading-text="Buscando...">Buscar</button>
      <?php if ($termo !== ''): ?>
        <a class="btn btn-secondary" href="alunos.php">Limpar</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="panel-body">
    <?php if ($termo !== ''): ?>
      <?= render_alert('info', 'Exibindo resultados para: ' . $termo, '') ?>
    <?php endif; ?>

    <?php if ($alunos === []): ?>
      <div class="empty-state">
        <strong><?= $termo !== '' ? 'Nenhum aluno encontrado para "' . e($termo) . '".' : 'Nenhum aluno cadastrado.' ?></strong>
        <p><?= $termo !== '' ? 'Tente outro termo ou limpe a busca.' : 'Clique em "Novo aluno" para cadastrar o primeiro aluno.' ?></p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Nome</th>
              <th scope="col">Matrícula</th>
              <th scope="col">E-mail</th>
              <th scope="col">Situação</th>
              <th scope="col" class="col-actions">Ações</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($alunos as $aluno): ?>
              <?php $bloqueado = is_blocked($aluno['bloqueado_ate'] ?? null); $ativos = (int) ($aluno['ativos'] ?? 0); ?>
              <tr>
                <td>
                  <a class="list-item-link" href="aluno_detalhe.php?id=<?= (int) $aluno['id'] ?>"><?= e($aluno['nome']) ?></a>
                </td>
                <td><?= e($aluno['matricula']) ?></td>
                <td><?= e($aluno['email']) ?></td>
                <td>
                  <?php if ($bloqueado): ?>
                    <?= badge('Bloqueado até ' . format_date($aluno['bloqueado_ate']), 'warning') ?>
                  <?php else: ?>
                    <?= badge('Sem bloqueio', 'success') ?>
                  <?php endif; ?>
                  <?php if ($ativos > 0): ?>
                    <span class="muted" style="margin-left:6px;"><?= $ativos ?> empréstimo(s) ativo(s)</span>
                  <?php endif; ?>
                </td>
                <td class="col-actions">
                  <div class="icon-actions">
                    <a class="icon-action" href="aluno_form.php?id=<?= (int) $aluno['id'] ?>" title="Editar" aria-label="Editar <?= e($aluno['nome']) ?>">
                      <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                    <form action="alunos.php" method="post" class="inline-form" data-confirm="Excluir o aluno &quot;<?= e($aluno['nome']) ?>&quot;? Esta ação removerá o aluno do cadastro.">
                      <input type="hidden" name="acao" value="excluir">
                      <input type="hidden" name="id" value="<?= (int) $aluno['id'] ?>">
                      <button type="submit" class="icon-action icon-action-danger" title="Excluir" aria-label="Excluir <?= e($aluno['nome']) ?>">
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
