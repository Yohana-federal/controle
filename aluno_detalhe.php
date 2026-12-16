<?php
declare(strict_types=1);

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

require_login();

$pdo = require __DIR__ . '/config/db.php';
$flash = get_flash();
$errors = [];

$id = isset($_GET['id']) ? (int) $_GET['id'] : (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    set_flash('error', 'Aluno inválido.', 'Selecione um aluno pela lista.');
    redirect('alunos.php');
}

function carregar_aluno(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, nome, matricula, email, telefone, curso, bloqueado_ate, removido_em, criado_em FROM alunos WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $aluno = $stmt->fetch();
    return $aluno ?: null;
}

$aluno = carregar_aluno($pdo, $id);
if ($aluno === null || $aluno['removido_em'] !== null) {
    set_flash('error', 'Aluno não encontrado.', 'O registro pode ter sido removido.');
    redirect('alunos.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'excluir') {
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT id, removido_em FROM alunos WHERE id = :id FOR UPDATE');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row || $row['removido_em'] !== null) {
            throw new RuntimeException('Aluno não encontrado.');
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
    $aluno = carregar_aluno($pdo, $id);
}

$ativosStmt = $pdo->prepare(
    'SELECT em.id, em.data_emprestimo, em.data_prevista, em.renovacoes_qtd,
            ex.codigo, l.titulo, l.autor
     FROM emprestimos em
     JOIN exemplares ex ON ex.id = em.exemplar_id
     JOIN livros l ON l.id = ex.livro_id
     WHERE em.aluno_id = :aluno_id AND em.data_devolucao IS NULL
     ORDER BY em.data_prevista ASC, em.id ASC'
);
$ativosStmt->execute([':aluno_id' => $id]);
$emprestimos_ativos = $ativosStmt->fetchAll();

$historicoStmt = $pdo->prepare(
    'SELECT em.data_emprestimo, em.data_prevista, em.data_devolucao, em.renovacoes_qtd,
            ex.codigo, l.titulo
     FROM emprestimos em
     JOIN exemplares ex ON ex.id = em.exemplar_id
     JOIN livros l ON l.id = ex.livro_id
     WHERE em.aluno_id = :aluno_id AND em.data_devolucao IS NOT NULL
     ORDER BY em.data_devolucao DESC, em.id DESC
     LIMIT 10'
);
$historicoStmt->execute([':aluno_id' => $id]);
$historico = $historicoStmt->fetchAll();

$bloqueado = is_blocked($aluno['bloqueado_ate'] ?? null);

$active_page = 'alunos';
$page_title = 'Detalhes do aluno';
require __DIR__ . '/includes/header.php';
?>

<a class="back-link" href="alunos.php">
  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M15 19l-7-7 7-7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
  Voltar para a lista
</a>

<div class="page-header-row">
  <div class="page-header">
    <p class="eyebrow">Detalhes</p>
    <h1 class="page-title"><?= e($aluno['nome']) ?></h1>
    <p class="page-subtitle">Informações do aluno e situação de empréstimos.</p>
  </div>
  <div class="page-header-actions">
    <a class="btn btn-primary" href="aluno_form.php?id=<?= $id ?>">Editar</a>
    <form action="aluno_detalhe.php?id=<?= $id ?>" method="post" class="inline-form" data-confirm="Excluir o aluno &quot;<?= e($aluno['nome']) ?>&quot;? Esta ação removerá o aluno do cadastro.">
      <input type="hidden" name="id" value="<?= $id ?>">
      <input type="hidden" name="acao" value="excluir">
      <button type="submit" class="btn btn-danger">Excluir</button>
    </form>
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

<section class="panel" aria-labelledby="dados-aluno">
  <div class="panel-header">
    <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
      <h2 id="dados-aluno" class="panel-title">Dados do aluno</h2>
      <?php if ($bloqueado): ?>
        <?= badge('Bloqueado até ' . format_date($aluno['bloqueado_ate']), 'warning') ?>
      <?php else: ?>
        <?= badge('Sem bloqueio', 'success') ?>
      <?php endif; ?>
    </div>
  </div>
  <div class="panel-body">
    <dl class="detail-list">
      <div><dt>Nome</dt><dd><?= e($aluno['nome']) ?></dd></div>
      <div><dt>Matrícula</dt><dd><?= e($aluno['matricula']) ?></dd></div>
      <div><dt>E-mail</dt><dd><?= e($aluno['email']) ?></dd></div>
      <div><dt>Telefone</dt><dd><?= e($aluno['telefone']) ?></dd></div>
      <div><dt>Curso</dt><dd><?= e($aluno['curso']) ?></dd></div>
      <div><dt>Bloqueio</dt><dd><?= $bloqueado ? 'Ativo até ' . format_date($aluno['bloqueado_ate']) : 'Sem bloqueio ativo' ?></dd></div>
    </dl>
  </div>
</section>

<section class="panel" aria-labelledby="ativos-aluno">
  <div class="panel-header">
    <h2 id="ativos-aluno" class="panel-title">Empréstimos ativos</h2>
    <p class="panel-subtitle">Empréstimos em aberto deste aluno.</p>
  </div>
  <div class="panel-body">
    <?php if ($emprestimos_ativos === []): ?>
      <div class="empty-state"><strong>Nenhum empréstimo ativo para este aluno.</strong></div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Livro</th>
              <th scope="col">Código</th>
              <th scope="col">Emprestado em</th>
              <th scope="col">Prevista</th>
              <th scope="col">Renovações</th>
              <th scope="col">Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($emprestimos_ativos as $emp): ?>
              <?php $atrasado = today() > $emp['data_prevista']; ?>
              <tr>
                <td><strong><?= e($emp['titulo']) ?></strong><br><span class="muted"><?= e($emp['autor']) ?></span></td>
                <td><code><?= e($emp['codigo']) ?></code></td>
                <td><?= e(format_date($emp['data_emprestimo'])) ?></td>
                <td><?= e(format_date($emp['data_prevista'])) ?></td>
                <td><?= (int) $emp['renovacoes_qtd'] ?>/3</td>
                <td><?= $atrasado ? badge('Atrasado', 'error') : badge('No prazo', 'success') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="panel" aria-labelledby="historico-aluno">
  <div class="panel-header">
    <h2 id="historico-aluno" class="panel-title">Histórico recente</h2>
    <p class="panel-subtitle">Últimas devoluções registradas (até 10).</p>
  </div>
  <div class="panel-body">
    <?php if ($historico === []): ?>
      <div class="empty-state"><strong>Nenhuma devolução registrada para este aluno.</strong></div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Livro</th>
              <th scope="col">Código</th>
              <th scope="col">Empréstimo</th>
              <th scope="col">Prevista</th>
              <th scope="col">Devolução</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($historico as $h): ?>
              <?php $atrasou = $h['data_devolucao'] !== null && $h['data_devolucao'] > $h['data_prevista']; ?>
              <tr>
                <td><?= e($h['titulo']) ?></td>
                <td><code><?= e($h['codigo']) ?></code></td>
                <td><?= e(format_date($h['data_emprestimo'])) ?></td>
                <td><?= e(format_date($h['data_prevista'])) ?></td>
                <td>
                  <?= e(format_date($h['data_devolucao'])) ?>
                  <?php if ($atrasou): ?> <?= badge('Atrasado', 'error') ?><?php endif; ?>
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
