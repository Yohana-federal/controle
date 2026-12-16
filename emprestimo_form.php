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

function carregar_emprestimo_edicao(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT em.id, em.aluno_id, em.exemplar_id, em.data_emprestimo, em.data_prevista,
                em.data_devolucao, em.renovacoes_qtd,
                a.nome AS aluno_nome, a.matricula,
                l.titulo AS livro_titulo, ex.codigo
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

function data_valida(string $valor): bool
{
    if ($valor === '') {
        return false;
    }
    $partes = explode('-', $valor);
    return count($partes) === 3
        && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) === 1
        && checkdate((int) $partes[1], (int) $partes[2], (int) $partes[0]);
}

$emprestimo = carregar_emprestimo_edicao($pdo, $id);
if ($emprestimo === null) {
    set_flash('error', 'Empréstimo não encontrado.', 'O registro pode ter sido excluído.');
    redirect('emprestimos.php');
}

$old = [
    'aluno_id' => (string) $emprestimo['aluno_id'],
    'exemplar_id' => (string) $emprestimo['exemplar_id'],
    'data_emprestimo' => (string) $emprestimo['data_emprestimo'],
    'data_prevista' => (string) $emprestimo['data_prevista'],
    'data_devolucao' => (string) ($emprestimo['data_devolucao'] ?? ''),
    'renovacoes_qtd' => (string) $emprestimo['renovacoes_qtd'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = [
        'aluno_id' => trim((string) ($_POST['aluno_id'] ?? '')),
        'exemplar_id' => trim((string) ($_POST['exemplar_id'] ?? '')),
        'data_emprestimo' => trim((string) ($_POST['data_emprestimo'] ?? '')),
        'data_prevista' => trim((string) ($_POST['data_prevista'] ?? '')),
        'data_devolucao' => trim((string) ($_POST['data_devolucao'] ?? '')),
        'renovacoes_qtd' => trim((string) ($_POST['renovacoes_qtd'] ?? '0')),
    ];

    $alunoId = (int) $old['aluno_id'];
    $exemplarId = (int) $old['exemplar_id'];
    $renovacoes = (int) $old['renovacoes_qtd'];

    if ($alunoId <= 0) {
        $errors[] = 'Selecione um aluno.';
    }
    if ($exemplarId <= 0) {
        $errors[] = 'Selecione um exemplar.';
    }
    if (!data_valida($old['data_emprestimo'])) {
        $errors[] = 'Informe uma data de empréstimo válida.';
    }
    if (!data_valida($old['data_prevista'])) {
        $errors[] = 'Informe uma data prevista válida.';
    }
    if ($old['data_devolucao'] !== '' && !data_valida($old['data_devolucao'])) {
        $errors[] = 'Informe uma data de devolução válida ou deixe em branco.';
    }
    if ($errors === []) {
        if ($old['data_prevista'] < $old['data_emprestimo']) {
            $errors[] = 'A data prevista não pode ser anterior à data de empréstimo.';
        }
        if ($old['data_devolucao'] !== '' && $old['data_devolucao'] < $old['data_emprestimo']) {
            $errors[] = 'A data de devolução não pode ser anterior à data de empréstimo.';
        }
        if ($renovacoes < 0 || $renovacoes > 3) {
            $errors[] = 'Informe uma quantidade válida de renovações (0 a 3).';
        }
    }

    if ($errors === []) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('SELECT id, data_devolucao FROM emprestimos WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $id]);
            if (!$stmt->fetch()) {
                throw new RuntimeException('Empréstimo não encontrado.');
            }

            $stmt = $pdo->prepare(
                'SELECT a.id, a.bloqueado_ate FROM alunos a WHERE a.id = :id AND a.removido_em IS NULL FOR UPDATE'
            );
            $stmt->execute([':id' => $alunoId]);
            $aluno = $stmt->fetch() ?: null;
            if ($aluno === null) {
                throw new RuntimeException('Aluno não encontrado ou removido do cadastro.');
            }

            $stmt = $pdo->prepare(
                'SELECT ex.id, ex.codigo, ex.removido_em, l.removido_em AS livro_removido
                 FROM exemplares ex JOIN livros l ON l.id = ex.livro_id
                 WHERE ex.id = :id FOR UPDATE'
            );
            $stmt->execute([':id' => $exemplarId]);
            $exemplar = $stmt->fetch() ?: null;
            if ($exemplar === null) {
                throw new RuntimeException('Exemplar não encontrado.');
            }
            if ($exemplar['removido_em'] !== null || $exemplar['livro_removido'] !== null) {
                throw new RuntimeException('O exemplar ' . $exemplar['codigo'] . ' foi removido do catálogo.');
            }

            $stmt = $pdo->prepare(
                'SELECT COUNT(*) FROM emprestimos
                 WHERE exemplar_id = :exemplar AND data_devolucao IS NULL AND id <> :id'
            );
            $stmt->execute([':exemplar' => $exemplarId, ':id' => $id]);
            if ((int) $stmt->fetchColumn() > 0) {
                throw new RuntimeException('O exemplar ' . $exemplar['codigo'] . ' já está emprestado em outro empréstimo ativo.');
            }

            $devolucao = $old['data_devolucao'] !== '' ? $old['data_devolucao'] : null;

            if ($devolucao === null) {
                if (is_blocked($aluno['bloqueado_ate'] ?? null)) {
                    throw new RuntimeException('Não é possível manter o empréstimo ativo: aluno bloqueado até ' . format_date($aluno['bloqueado_ate']) . '.');
                }
                $stmt = $pdo->prepare(
                    'SELECT COUNT(*) FROM emprestimos
                     WHERE aluno_id = :aluno AND data_devolucao IS NULL AND id <> :id'
                );
                $stmt->execute([':aluno' => $alunoId, ':id' => $id]);
                if ((int) $stmt->fetchColumn() >= 2) {
                    throw new RuntimeException('O aluno já possui 2 empréstimos ativos. Limite total: 2.');
                }
            }

            $pdo->prepare(
                'UPDATE emprestimos
                 SET aluno_id = :aluno, exemplar_id = :exemplar, data_emprestimo = :emprestimo,
                     data_prevista = :prevista, data_devolucao = :devolucao, renovacoes_qtd = :renovacoes
                 WHERE id = :id'
            )->execute([
                ':aluno' => $alunoId,
                ':exemplar' => $exemplarId,
                ':emprestimo' => $old['data_emprestimo'],
                ':prevista' => $old['data_prevista'],
                ':devolucao' => $devolucao,
                ':renovacoes' => $renovacoes,
                ':id' => $id,
            ]);

            $texto = 'As informações do empréstimo foram salvas.';
            if ($devolucao !== null && $devolucao > $old['data_prevista']) {
                $novoBloqueio = add_days($devolucao, 7);
                $atual = $aluno['bloqueado_ate'];
                $efetivo = ($atual === null || $atual === '' || $novoBloqueio > $atual) ? $novoBloqueio : $atual;
                $pdo->prepare('UPDATE alunos SET bloqueado_ate = :bloqueio WHERE id = :id')
                    ->execute([':bloqueio' => $efetivo, ':id' => $alunoId]);
                $texto .= ' Devolução com atraso: aluno bloqueado até ' . format_date($efetivo) . '.';
            }

            $pdo->commit();
            set_flash('success', 'Empréstimo atualizado com sucesso.', $texto);
            redirect('emprestimo_detalhe.php?id=' . $id);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Não foi possível salvar o empréstimo. Tente novamente.';
            if (!($e instanceof RuntimeException)) {
                error_log('BiblioFácil - erro ao editar empréstimo: ' . $e->getMessage());
            }
        }
    }
}

$alunosStmt = $pdo->prepare(
    'SELECT id, nome, matricula FROM alunos
     WHERE removido_em IS NULL OR id = :atual
     ORDER BY nome ASC'
);
$alunosStmt->execute([':atual' => (int) $emprestimo['aluno_id']]);
$alunos = $alunosStmt->fetchAll();

$exemplares = $pdo->prepare(
    'SELECT ex.id, ex.codigo, l.titulo
     FROM exemplares ex
     JOIN livros l ON l.id = ex.livro_id
     WHERE ex.removido_em IS NULL AND l.removido_em IS NULL
       AND (NOT EXISTS (
               SELECT 1 FROM emprestimos em
               WHERE em.exemplar_id = ex.id AND em.data_devolucao IS NULL AND em.id <> :id
            ) OR ex.id = :atual)
     ORDER BY l.titulo ASC, ex.codigo ASC'
);
$exemplares->execute([':id' => $id, ':atual' => (int) $emprestimo['exemplar_id']]);
$exemplares = $exemplares->fetchAll();

$active_page = 'emprestimos';
$page_title = 'Editar empréstimo';
require __DIR__ . '/includes/header.php';
?>

<a class="back-link" href="emprestimo_detalhe.php?id=<?= (int) $id ?>">
  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M15 19l-7-7 7-7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
  Voltar
</a>

<div class="page-header">
  <p class="eyebrow">Cadastro</p>
  <h1 class="page-title">Editar empréstimo #<?= (int) $id ?></h1>
  <p class="page-subtitle">Ajuste os dados do empréstimo. As regras de bloqueio, limite e renovação continuam sendo validadas.</p>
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

<section class="panel" aria-labelledby="form-emprestimo-titulo">
  <div class="panel-header">
    <h2 id="form-emprestimo-titulo" class="panel-title">Dados do empréstimo</h2>
    <p class="panel-subtitle">Campos com <span class="required">*</span> são obrigatórios.</p>
  </div>
  <div class="panel-body">
    <form action="emprestimo_form.php?id=<?= (int) $id ?>" method="post" class="form-grid" data-loading novalidate>
      <input type="hidden" name="id" value="<?= (int) $id ?>">

      <div class="field">
        <label class="field-label" for="aluno_id">Aluno <span class="required">*</span></label>
        <select class="input app-input" id="aluno_id" name="aluno_id" required>
          <?php foreach ($alunos as $aluno): ?>
            <option value="<?= (int) $aluno['id'] ?>"<?= (string) $aluno['id'] === $old['aluno_id'] ? ' selected' : '' ?>>
              <?= e($aluno['nome']) ?> — <?= e($aluno['matricula']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label class="field-label" for="exemplar_id">Exemplar <span class="required">*</span></label>
        <select class="input app-input" id="exemplar_id" name="exemplar_id" required>
          <?php foreach ($exemplares as $ex): ?>
            <option value="<?= (int) $ex['id'] ?>"<?= (string) $ex['id'] === $old['exemplar_id'] ? ' selected' : '' ?>>
              <?= e($ex['titulo']) ?> — <?= e($ex['codigo']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <p class="field-hint">Somente exemplares disponíveis (ou o exemplar atual deste empréstimo).</p>
      </div>

      <div class="field">
        <label class="field-label" for="data_emprestimo">Emprestado em <span class="required">*</span></label>
        <input class="input app-input" type="date" id="data_emprestimo" name="data_emprestimo" value="<?= e($old['data_emprestimo']) ?>" required>
      </div>

      <div class="field">
        <label class="field-label" for="data_prevista">Devolução prevista <span class="required">*</span></label>
        <input class="input app-input" type="date" id="data_prevista" name="data_prevista" value="<?= e($old['data_prevista']) ?>" required>
        <p class="field-hint">Prazo padrão: 14 dias da data de empréstimo (renovações somam +7 dias cada).</p>
      </div>

      <div class="field">
        <label class="field-label" for="renovacoes_qtd">Renovações <span class="required">*</span></label>
        <input class="input app-input" type="number" id="renovacoes_qtd" name="renovacoes_qtd" value="<?= e($old['renovacoes_qtd']) ?>" min="0" max="3" required>
      </div>

      <div class="field">
        <label class="field-label" for="data_devolucao">Devolvido em <span class="field-optional">(opcional)</span></label>
        <input class="input app-input" type="date" id="data_devolucao" name="data_devolucao" value="<?= e($old['data_devolucao']) ?>">
        <p class="field-hint">Deixe em branco para manter o empréstimo ativo. Se a devolução estiver fora do prazo, o bloqueio de 7 dias é aplicado.</p>
      </div>

      <div class="form-actions form-actions-end">
        <button type="submit" class="btn btn-primary" data-loading-text="Salvando...">Salvar alterações</button>
        <a class="btn btn-secondary" href="emprestimo_detalhe.php?id=<?= (int) $id ?>">Cancelar</a>
      </div>
    </form>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
