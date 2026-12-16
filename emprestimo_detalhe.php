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
    set_flash('error', 'Empréstimo inválido.', 'Selecione um empréstimo pela lista.');
    redirect('emprestimos.php');
}

function carregar_emprestimo(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT em.id, em.aluno_id, em.exemplar_id, em.data_emprestimo, em.data_prevista,
                em.data_devolucao, em.renovacoes_qtd, em.criado_em,
                a.nome AS aluno_nome, a.matricula, a.email, a.bloqueado_ate,
                l.titulo AS livro_titulo, l.autor AS livro_autor, ex.codigo
         FROM emprestimos em
         JOIN alunos a ON a.id = em.aluno_id
         JOIN exemplares ex ON ex.id = em.exemplar_id
         JOIN livros l ON l.id = ex.livro_id
         WHERE em.id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

$emprestimo = carregar_emprestimo($pdo, $id);
if ($emprestimo === null) {
    set_flash('error', 'Empréstimo não encontrado.', 'O registro pode ter sido excluído.');
    redirect('emprestimos.php');
}

$acao = (string) ($_POST['acao'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($acao, ['renovar', 'devolver', 'excluir'], true)) {
    try {
        $pdo->beginTransaction();

        if ($acao === 'excluir') {
            $stmt = $pdo->prepare('SELECT id FROM emprestimos WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $id]);
            if (!$stmt->fetch()) {
                throw new RuntimeException('Empréstimo não encontrado.');
            }
            $pdo->prepare('DELETE FROM emprestimos WHERE id = :id')->execute([':id' => $id]);
            $pdo->commit();
            set_flash('success', 'Empréstimo excluído com sucesso.', 'O registro foi removido.');
            redirect('emprestimos.php');
        }

        $stmt = $pdo->prepare(
            'SELECT em.id, em.aluno_id, em.exemplar_id, em.data_prevista, em.data_devolucao,
                    em.renovacoes_qtd, a.bloqueado_ate
             FROM emprestimos em
             JOIN alunos a ON a.id = em.aluno_id
             WHERE em.id = :id
             FOR UPDATE'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch() ?: null;

        if ($row === null) {
            throw new RuntimeException('Empréstimo não encontrado.');
        }
        if ($row['data_devolucao'] !== null) {
            throw new RuntimeException('Este empréstimo já foi devolvido.');
        }

        if ($acao === 'renovar') {
            if (today() > (string) $row['data_prevista']) {
                throw new RuntimeException('Não é possível renovar: empréstimo em atraso. Realize a devolução (haverá penalidade).');
            }
            if (is_blocked($row['bloqueado_ate'] ?? null)) {
                throw new RuntimeException('Não é possível renovar: aluno bloqueado até ' . format_date($row['bloqueado_ate']) . '.');
            }
            if ((int) $row['renovacoes_qtd'] >= 3) {
                throw new RuntimeException('Não é possível renovar: limite de 3 renovações atingido.');
            }

            $nova_prevista = add_days((string) $row['data_prevista'], 7);
            $pdo->prepare(
                'UPDATE emprestimos SET data_prevista = :nova, renovacoes_qtd = renovacoes_qtd + 1 WHERE id = :id'
            )->execute([':nova' => $nova_prevista, ':id' => $id]);

            $pdo->commit();
            set_flash(
                'success',
                'Empréstimo renovado.',
                'Nova data prevista: ' . format_date($nova_prevista) . ' (renovação ' . ((int) $row['renovacoes_qtd'] + 1) . '/3).'
            );
            redirect('emprestimo_detalhe.php?id=' . $id);
        }

        // devolver
        $hoje = today();
        $pdo->prepare('UPDATE emprestimos SET data_devolucao = :hoje WHERE id = :id')
            ->execute([':hoje' => $hoje, ':id' => $id]);

        if ($hoje > (string) $row['data_prevista']) {
            $novo_bloqueio = add_days($hoje, 7);
            $atual = $row['bloqueado_ate'];
            $efetivo = ($atual === null || $atual === '' || $novo_bloqueio > $atual) ? $novo_bloqueio : $atual;
            $pdo->prepare('UPDATE alunos SET bloqueado_ate = :bloqueio WHERE id = :id')
                ->execute([':bloqueio' => $efetivo, ':id' => $row['aluno_id']]);
            $titulo = 'Devolução registrada com atraso. Aluno bloqueado até ' . format_date($efetivo) . '.';
            $texto = 'O exemplar foi liberado. Bloqueio de 7 dias aplicado (mantido o maior vigente).';
        } else {
            $titulo = 'Devolução registrada com sucesso. Exemplar disponível.';
            $texto = 'Não há bloqueio porque a devolução foi feita no prazo.';
        }

        $pdo->commit();
        set_flash('success', $titulo, $texto);
        redirect('emprestimo_detalhe.php?id=' . $id);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errors[] = $e instanceof RuntimeException
            ? $e->getMessage()
            : 'Não foi possível concluir a operação. Tente novamente.';
        if (!($e instanceof RuntimeException)) {
            error_log('BiblioFácil - erro ao operar empréstimo: ' . $e->getMessage());
        }
    }

    $emprestimo = carregar_emprestimo($pdo, $id);
}

$ativo = $emprestimo['data_devolucao'] === null;
$atrasado = $ativo && today() > $emprestimo['data_prevista'];
$com_atraso = !$ativo && $emprestimo['data_devolucao'] > $emprestimo['data_prevista'];
$bloqueado = is_blocked($emprestimo['bloqueado_ate'] ?? null);
$pode_renovar = $ativo && !$atrasado && !$bloqueado && (int) $emprestimo['renovacoes_qtd'] < 3;

$active_page = 'emprestimos';
$page_title = 'Detalhes do empréstimo';
require __DIR__ . '/includes/header.php';
?>

<a class="back-link" href="emprestimos.php">
  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M15 19l-7-7 7-7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
  Voltar para a lista
</a>

<div class="page-header-row">
  <div class="page-header">
    <p class="eyebrow">Detalhes</p>
    <h1 class="page-title">Empréstimo #<?= (int) $emprestimo['id'] ?></h1>
    <p class="page-subtitle">Informações do empréstimo realizado em <?= e(format_date($emprestimo['data_emprestimo'])) ?>.</p>
  </div>
  <div class="page-header-actions">
    <a class="btn btn-primary" href="emprestimo_form.php?id=<?= (int) $emprestimo['id'] ?>">Editar</a>
    <form action="emprestimo_detalhe.php?id=<?= (int) $emprestimo['id'] ?>" method="post" class="inline-form" data-confirm="Excluir o empréstimo #<?= (int) $emprestimo['id'] ?>? O registro será removido.">
      <input type="hidden" name="id" value="<?= (int) $emprestimo['id'] ?>">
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

<section class="panel" aria-labelledby="dados-emprestimo">
  <div class="panel-header">
    <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
      <h2 id="dados-emprestimo" class="panel-title">Dados do empréstimo</h2>
      <?php if ($ativo): ?>
        <?= $atrasado ? badge('Atrasado', 'error') : badge('Ativo', 'success') ?>
      <?php else: ?>
        <?= $com_atraso ? badge('Devolvido com atraso', 'warning') : badge('Devolvido no prazo', 'info') ?>
      <?php endif; ?>
    </div>
  </div>
  <div class="panel-body">
    <dl class="detail-list">
      <div><dt>Aluno</dt><dd><?= e($emprestimo['aluno_nome']) ?></dd></div>
      <div><dt>Matrícula</dt><dd><?= e($emprestimo['matricula']) ?></dd></div>
      <div><dt>E-mail</dt><dd><?= e($emprestimo['email']) ?></dd></div>
      <div><dt>Livro</dt><dd><?= e($emprestimo['livro_titulo']) ?></dd></div>
      <div><dt>Autor</dt><dd><?= e($emprestimo['livro_autor']) ?></dd></div>
      <div><dt>Código do exemplar</dt><dd><code><?= e($emprestimo['codigo']) ?></code></dd></div>
      <div><dt>Emprestado em</dt><dd><?= e(format_date($emprestimo['data_emprestimo'])) ?></dd></div>
      <div><dt>Devolução prevista</dt><dd><?= e(format_date($emprestimo['data_prevista'])) ?></dd></div>
      <div><dt>Devolução realizada</dt><dd><?= $ativo ? 'Em aberto' : e(format_date($emprestimo['data_devolucao'])) ?></dd></div>
      <div><dt>Renovações</dt><dd><?= (int) $emprestimo['renovacoes_qtd'] ?>/3</dd></div>
      <div><dt>Situação do aluno</dt><dd><?= $bloqueado ? 'Bloqueado até ' . format_date($emprestimo['bloqueado_ate']) : 'Sem bloqueio ativo' ?></dd></div>
      <div><dt>Registrado em</dt><dd><?= e((string) $emprestimo['criado_em']) ?></dd></div>
    </dl>

    <?php if ($ativo): ?>
      <div class="detail-card-actions">
        <?php if ($pode_renovar): ?>
          <form action="emprestimo_detalhe.php?id=<?= (int) $emprestimo['id'] ?>" method="post" class="inline-form" data-loading>
            <input type="hidden" name="id" value="<?= (int) $emprestimo['id'] ?>">
            <input type="hidden" name="acao" value="renovar">
            <button type="submit" class="btn btn-secondary" data-loading-text="Renovando...">Renovar +7 dias</button>
          </form>
        <?php else: ?>
          <span class="muted">Renovação indisponível (<?= (int) $emprestimo['renovacoes_qtd'] ?>/3<?= $atrasado || $bloqueado ? ', verifique a situação acima' : '' ?>).</span>
        <?php endif; ?>

        <form action="emprestimo_detalhe.php?id=<?= (int) $emprestimo['id'] ?>" method="post" class="inline-form" data-loading data-confirm-devolucao data-aluno="<?= e($emprestimo['aluno_nome']) ?>" data-livro="<?= e($emprestimo['livro_titulo']) ?>">
          <input type="hidden" name="id" value="<?= (int) $emprestimo['id'] ?>">
          <input type="hidden" name="acao" value="devolver">
          <button type="submit" class="btn btn-danger" data-loading-text="Processando...">Devolver</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
