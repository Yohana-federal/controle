<?php
declare(strict_types=1);

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

require_login();

$pdo = require __DIR__ . '/config/db.php';
$flash = get_flash();

$aba = (string) ($_GET['aba'] ?? 'novo');
if (!in_array($aba, ['novo', 'ativos', 'devolvidos'], true)) {
    $aba = 'novo';
}

$erro = null;
$aluno = null;
$matricula = '';
$ativos_aluno = [];
$slots_disponiveis = 0;
$acao = (string) ($_POST['acao'] ?? '');

function carregar_aluno_por_matricula(PDO $pdo, string $matricula): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, nome, matricula, email, telefone, curso, bloqueado_ate
         FROM alunos
         WHERE matricula = :matricula AND removido_em IS NULL
         LIMIT 1'
    );
    $stmt->execute([':matricula' => $matricula]);
    return $stmt->fetch() ?: null;
}

function contar_ativos_aluno(PDO $pdo, int $alunoId): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM emprestimos WHERE aluno_id = :id AND data_devolucao IS NULL');
    $stmt->execute([':id' => $alunoId]);
    return (int) $stmt->fetchColumn();
}

function buscar_ativos_aluno(PDO $pdo, int $alunoId): array
{
    $stmt = $pdo->prepare(
        'SELECT em.id, em.data_emprestimo, em.data_prevista, em.renovacoes_qtd,
                ex.codigo, l.titulo, l.autor
         FROM emprestimos em
         JOIN exemplares ex ON ex.id = em.exemplar_id
         JOIN livros l ON l.id = ex.livro_id
         WHERE em.aluno_id = :id AND em.data_devolucao IS NULL
         ORDER BY em.data_prevista ASC, em.id ASC'
    );
    $stmt->execute([':id' => $alunoId]);
    return $stmt->fetchAll();
}

if ($acao === 'buscar_aluno') {
    $matricula = trim((string) ($_POST['matricula'] ?? ''));
    if ($matricula === '') {
        $erro = ['type' => 'error', 'title' => 'Informe a matrícula do aluno.', 'text' => 'Digite a matrícula para buscar.'];
    } else {
        $aluno = carregar_aluno_por_matricula($pdo, $matricula);
        if ($aluno === null) {
            $erro = ['type' => 'error', 'title' => 'Aluno não encontrado.', 'text' => 'Confira a matrícula digitada.'];
        } else {
            $ativos_aluno = buscar_ativos_aluno($pdo, (int) $aluno['id']);
            $slots_disponiveis = max(0, 2 - count($ativos_aluno));
            if (is_blocked($aluno['bloqueado_ate'] ?: null)) {
                $erro = [
                    'type' => 'error',
                    'title' => 'Empréstimo impedido: aluno bloqueado até ' . format_date($aluno['bloqueado_ate']) . '.',
                    'text' => 'Não é possível registrar novos empréstimos até esta data.',
                ];
            } elseif ($slots_disponiveis <= 0) {
                $erro = [
                    'type' => 'warning',
                    'title' => 'Aluno já possui 2 empréstimos ativos.',
                    'text' => 'Devolva ao menos um exemplar para registrar um novo empréstimo.',
                ];
            }
        }
    }
} elseif ($acao === 'confirmar') {
    $aluno_id = (int) ($_POST['aluno_id'] ?? 0);
    $exemplar_ids = $_POST['exemplar_ids'] ?? [];
    if (!is_array($exemplar_ids)) {
        $exemplar_ids = [];
    }
    $exemplar_ids = array_values(array_unique(array_map('intval', $exemplar_ids)));
    $exemplar_ids = array_values(array_filter($exemplar_ids, static fn($v) => $v > 0));

    if ($aluno_id <= 0) {
        $erro = ['type' => 'error', 'title' => 'Selecione um aluno.', 'text' => 'Busque o aluno pelo passo 1.'];
    } elseif (count($exemplar_ids) < 1 || count($exemplar_ids) > 2) {
        $erro = ['type' => 'error', 'title' => 'Selecione 1 ou 2 exemplares disponíveis.', 'text' => 'Marque ao menos um exemplar (máximo 2).'];
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'SELECT id, nome, matricula, email, telefone, curso, bloqueado_ate
                 FROM alunos WHERE id = :id AND removido_em IS NULL FOR UPDATE'
            );
            $stmt->execute([':id' => $aluno_id]);
            $alunoDb = $stmt->fetch() ?: null;
            if ($alunoDb === null) {
                throw new RuntimeException('Aluno não encontrado.');
            }
            if (is_blocked($alunoDb['bloqueado_ate'] ?: null)) {
                throw new RuntimeException('Empréstimo impedido: aluno bloqueado até ' . format_date($alunoDb['bloqueado_ate']) . '.');
            }

            // Trava o aluno (acima) e conta ativos para garantir o limite de 2 exemplares.
            $ativosCountStmt = $pdo->prepare('SELECT COUNT(*) FROM emprestimos WHERE aluno_id = :id AND data_devolucao IS NULL');
            $ativosCountStmt->execute([':id' => $aluno_id]);
            $ativosAtuais = (int) $ativosCountStmt->fetchColumn();
            if ($ativosAtuais + count($exemplar_ids) > 2) {
                throw new RuntimeException('O aluno já possui ' . $ativosAtuais . ' empréstimo(s) ativo(s). Limite total: 2.');
            }

            $hoje = today();
            $prevista = add_days($hoje, 14);
            $titulos = [];

            $selEx = $pdo->prepare(
                'SELECT e.id, e.codigo, e.removido_em, l.titulo, l.removido_em AS livro_removido
                 FROM exemplares e
                 JOIN livros l ON l.id = e.livro_id
                 WHERE e.id = :id
                 FOR UPDATE'
            );
            $ativoEx = $pdo->prepare('SELECT COUNT(*) FROM emprestimos WHERE exemplar_id = :id AND data_devolucao IS NULL');
            $ins = $pdo->prepare(
                'INSERT INTO emprestimos (aluno_id, exemplar_id, data_emprestimo, data_prevista, data_devolucao, renovacoes_qtd)
                 VALUES (:aluno_id, :exemplar_id, :data_emprestimo, :data_prevista, NULL, 0)'
            );

            foreach ($exemplar_ids as $exId) {
                $selEx->execute([':id' => $exId]);
                $ex = $selEx->fetch();
                if (!$ex) {
                    throw new RuntimeException('Exemplar não encontrado (ID ' . $exId . ').');
                }
                if ($ex['removido_em'] !== null || $ex['livro_removido'] !== null) {
                    throw new RuntimeException('O exemplar ' . $ex['codigo'] . ' foi removido do catálogo.');
                }
                $ativoEx->execute([':id' => $exId]);
                if ((int) $ativoEx->fetchColumn() > 0) {
                    throw new RuntimeException('O exemplar ' . $ex['codigo'] . ' não está disponível para empréstimo.');
                }

                $ins->execute([
                    ':aluno_id' => $aluno_id,
                    ':exemplar_id' => $exId,
                    ':data_emprestimo' => $hoje,
                    ':data_prevista' => $prevista,
                ]);
                $titulos[] = $ex['titulo'] . ' (' . $ex['codigo'] . ')';
            }

            $pdo->commit();
            set_flash('success', 'Empréstimo registrado com sucesso.', 'Exemplar(es): ' . implode('; ', $titulos) . '. Devolução prevista: ' . format_date($prevista) . ' (14 dias).');
            redirect('emprestimos.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof RuntimeException) {
                $erro = ['type' => 'error', 'title' => $e->getMessage(), 'text' => 'Revise os dados e tente novamente.'];
            } else {
                error_log('BiblioFácil - erro ao registrar empréstimo: ' . $e->getMessage());
                $erro = ['type' => 'error', 'title' => 'Não foi possível registrar o empréstimo.', 'text' => 'Tente novamente em instantes.'];
            }
        }

        $aluno = carregar_aluno_por_matricula($pdo, $matricula);
        // Se POST veio sem matrícula, tenta carregar pelo id
        if ($aluno === null && $aluno_id > 0) {
            $stmt = $pdo->prepare('SELECT id, nome, matricula, email, telefone, curso, bloqueado_ate FROM alunos WHERE id = :id AND removido_em IS NULL LIMIT 1');
            $stmt->execute([':id' => $aluno_id]);
            $aluno = $stmt->fetch() ?: null;
        }
        if ($aluno) {
            $matricula = $aluno['matricula'];
            $ativos_aluno = buscar_ativos_aluno($pdo, (int) $aluno['id']);
            $slots_disponiveis = max(0, 2 - count($ativos_aluno));
        }
    }
} elseif ($acao === 'renovar') {
    $id = (int) ($_POST['emprestimo_id'] ?? 0);
    $aba = 'ativos';
    if ($id <= 0) {
        $erro = ['type' => 'error', 'title' => 'Não foi possível renovar.', 'text' => 'Empréstimo inválido.'];
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'SELECT em.id, em.aluno_id, em.data_devolucao, em.data_prevista, em.renovacoes_qtd, a.bloqueado_ate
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
                throw new RuntimeException('Não é possível renovar um empréstimo já devolvido.');
            }
            if (today() > (string) $row['data_prevista']) {
                throw new RuntimeException('Não é possível renovar: empréstimo em atraso. Realize a devolução (haverá penalidade).');
            }
            if (is_blocked($row['bloqueado_ate'] ?: null)) {
                throw new RuntimeException('Não é possível renovar: aluno bloqueado até ' . format_date($row['bloqueado_ate']) . '.');
            }
            if ((int) $row['renovacoes_qtd'] >= 3) {
                throw new RuntimeException('Não é possível renovar: limite de 3 renovações atingido.');
            }

            $nova_prevista = add_days((string) $row['data_prevista'], 7);
            $update = $pdo->prepare('UPDATE emprestimos SET data_prevista = :nova, renovacoes_qtd = renovacoes_qtd + 1 WHERE id = :id');
            $update->execute([':nova' => $nova_prevista, ':id' => $id]);
            $pdo->commit();

            set_flash('success', 'Empréstimo renovado.', 'Nova data prevista: ' . format_date($nova_prevista) . ' (renovação ' . ((int) $row['renovacoes_qtd'] + 1) . '/3).');
            redirect('emprestimos.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof RuntimeException) {
                $erro = ['type' => 'error', 'title' => $e->getMessage(), 'text' => 'Verifique a situação do empréstimo.'];
            } else {
                error_log('BiblioFácil - erro ao renovar: ' . $e->getMessage());
                $erro = ['type' => 'error', 'title' => 'Não foi possível renovar o empréstimo.', 'text' => 'Tente novamente em instantes.'];
            }
        }
    }
} elseif ($acao === 'devolver') {
    $id = (int) ($_POST['emprestimo_id'] ?? 0);
    $aba = 'ativos';
    if ($id <= 0) {
        $erro = ['type' => 'error', 'title' => 'Não foi possível devolver.', 'text' => 'Empréstimo inválido.'];
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'SELECT em.id, em.aluno_id, em.exemplar_id, em.data_prevista, em.data_devolucao, a.bloqueado_ate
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

            $hoje = today();
            $upd = $pdo->prepare('UPDATE emprestimos SET data_devolucao = :hoje WHERE id = :id');
            $upd->execute([':hoje' => $hoje, ':id' => $id]);

            if ($hoje > (string) $row['data_prevista']) {
                $novo_bloqueio = add_days($hoje, 7);
                $atual = $row['bloqueado_ate'];
                $efetivo = ($atual === null || $atual === '' || $novo_bloqueio > $atual) ? $novo_bloqueio : $atual;
                $bloqueia = $pdo->prepare('UPDATE alunos SET bloqueado_ate = :bloqueio WHERE id = :id');
                $bloqueia->execute([':bloqueio' => $efetivo, ':id' => $row['aluno_id']]);
                $titulo = 'Devolução registrada com atraso. Aluno bloqueado até ' . format_date($efetivo) . '.';
                $texto = 'O exemplar foi liberado. Bloqueio de 7 dias aplicado (mantido o maior vigente).';
            } else {
                $titulo = 'Devolução registrada com sucesso. Exemplar disponível.';
                $texto = 'Não há bloqueio porque a devolução foi feita no prazo.';
            }

            $pdo->commit();
            set_flash('success', $titulo, $texto);
            redirect('emprestimos.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof RuntimeException) {
                $erro = ['type' => 'error', 'title' => $e->getMessage(), 'text' => 'Verifique a situação do empréstimo.'];
            } else {
                error_log('BiblioFácil - erro ao devolver: ' . $e->getMessage());
                $erro = ['type' => 'error', 'title' => 'Não foi possível concluir a devolução.', 'text' => 'Tente novamente em instantes.'];
            }
        }
    }
}

// Dados para a aba "novo"
$exemplares_disponiveis = $pdo->query(
    "SELECT ex.id, ex.codigo, l.titulo, l.autor
     FROM exemplares ex
     JOIN livros l ON l.id = ex.livro_id
     WHERE ex.removido_em IS NULL
       AND l.removido_em IS NULL
       AND NOT EXISTS (
           SELECT 1 FROM emprestimos em
           WHERE em.exemplar_id = ex.id AND em.data_devolucao IS NULL
       )
     ORDER BY l.titulo ASC, ex.codigo ASC"
)->fetchAll();

$ativos = $pdo->query(
    'SELECT em.id, em.data_emprestimo, em.data_prevista, em.data_devolucao, em.renovacoes_qtd,
            a.nome AS aluno_nome, a.matricula,
            l.titulo AS livro_titulo, ex.codigo
     FROM emprestimos em
     JOIN alunos a ON a.id = em.aluno_id
     JOIN exemplares ex ON ex.id = em.exemplar_id
     JOIN livros l ON l.id = ex.livro_id
     WHERE em.data_devolucao IS NULL
     ORDER BY em.data_prevista ASC, em.id ASC'
)->fetchAll();

$devolvidos = $pdo->query(
    'SELECT em.id, em.data_emprestimo, em.data_prevista, em.data_devolucao, em.renovacoes_qtd,
            a.nome AS aluno_nome, a.matricula,
            l.titulo AS livro_titulo, ex.codigo
     FROM emprestimos em
     JOIN alunos a ON a.id = em.aluno_id
     JOIN exemplares ex ON ex.id = em.exemplar_id
     JOIN livros l ON l.id = ex.livro_id
     WHERE em.data_devolucao IS NOT NULL
     ORDER BY em.data_devolucao DESC, em.id DESC'
)->fetchAll();

$active_page = 'emprestimos';
$page_title = 'Empréstimos';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <p class="eyebrow">Empréstimos > <?= $aba === 'novo' ? 'Novo empréstimo' : ($aba === 'ativos' ? 'Ativos' : 'Devolvidos') ?></p>
  <h1 class="page-title">Empréstimos</h1>
  <p class="page-subtitle">Registre empréstimos (até 2 exemplares), renove por item e registre devoluções.</p>
</div>

<div class="alert-area">
  <?php if ($erro !== null): ?>
    <?= render_alert($erro['type'], $erro['title'], $erro['text']) ?>
  <?php elseif ($flash !== null): ?>
    <?= render_alert($flash['type'], $flash['title'], $flash['text']) ?>
  <?php endif; ?>
</div>

<nav class="tabs" aria-label="Seções de empréstimos">
  <a class="tab-link<?= $aba === 'novo' ? ' active' : '' ?>" href="emprestimo_realizar.php?aba=novo"<?= $aba === 'novo' ? ' aria-current="page"' : '' ?>>Novo empréstimo</a>
  <a class="tab-link<?= $aba === 'ativos' ? ' active' : '' ?>" href="emprestimo_realizar.php?aba=ativos"<?= $aba === 'ativos' ? ' aria-current="page"' : '' ?>>Ativos <span class="tab-count"><?= count($ativos) ?></span></a>
  <a class="tab-link<?= $aba === 'devolvidos' ? ' active' : '' ?>" href="emprestimo_realizar.php?aba=devolvidos"<?= $aba === 'devolvidos' ? ' aria-current="page"' : '' ?>>Devolvidos</a>
</nav>

<?php if ($aba === 'novo'): ?>
  <section class="panel" aria-labelledby="novo-emprestimo-titulo">
    <div class="panel-header">
      <h2 id="novo-emprestimo-titulo" class="panel-title">Novo empréstimo</h2>
      <p class="panel-subtitle">Passo 1: identifique o aluno. Passo 2: escolha até 2 exemplares disponíveis.</p>
    </div>
    <div class="panel-body">
      <div class="step-block">
        <h3 class="step-title"><span class="step-number">1</span> Identificar aluno</h3>
        <form action="emprestimo_realizar.php?aba=novo" method="post" class="search-form" data-loading>
          <input type="hidden" name="acao" value="buscar_aluno">
          <label class="sr-only" for="matricula-aluno">Matrícula do aluno</label>
          <input class="input app-input" type="search" id="matricula-aluno" name="matricula" value="<?= e($matricula) ?>" placeholder="Ex.: 202400112">
          <button type="submit" class="btn btn-primary" data-loading-text="Buscando aluno...">Buscar aluno</button>
        </form>

        <?php if ($aluno !== null): ?>
          <div class="student-card">
            <div class="student-card-head">
              <h4><?= e($aluno['nome']) ?></h4>
              <?php if (is_blocked($aluno['bloqueado_ate'] ?: null)): ?>
                <?= badge('Bloqueado até ' . format_date($aluno['bloqueado_ate']), 'warning') ?>
              <?php else: ?>
                <?= badge('Sem bloqueio', 'success') ?>
              <?php endif; ?>
            </div>
            <dl class="detail-list">
              <div><dt>Matrícula</dt><dd><?= e($aluno['matricula']) ?></dd></div>
              <div><dt>E-mail</dt><dd><?= e($aluno['email']) ?></dd></div>
              <div><dt>Telefone</dt><dd><?= e($aluno['telefone']) ?></dd></div>
              <div><dt>Curso</dt><dd><?= e($aluno['curso']) ?></dd></div>
              <div><dt>Empréstimos ativos</dt><dd><?= count($ativos_aluno) ?> de 2</dd></div>
            </dl>
          </div>

          <?php if ($ativos_aluno !== []): ?>
            <div style="margin-top:12px;">
              <p class="field-hint"><strong>Ativos do aluno:</strong>
                <?php
                  $parts = [];
                  foreach ($ativos_aluno as $a) { $parts[] = $a['titulo'] . ' (' . $a['codigo'] . ')'; }
                  echo e(implode('; ', $parts));
                ?>
              </p>
            </div>
          <?php endif; ?>
        <?php endif; ?>
      </div>

      <?php if ($aluno !== null && !is_blocked($aluno['bloqueado_ate'] ?: null) && $slots_disponiveis > 0): ?>
        <div class="step-block">
          <h3 class="step-title"><span class="step-number">2</span> Escolher exemplar(es) e confirmar</h3>
          <p class="field-hint">Você pode selecionar até <?= $slots_disponiveis ?> exemplar(es) neste empréstimo (limite total: 2 ativos por aluno).</p>

          <?php if ($exemplares_disponiveis === []): ?>
            <?= render_alert('warning', 'Nenhum exemplar disponível no momento.', 'Cadastre um livro ou aguarde uma devolução.') ?>
          <?php else: ?>
            <form action="emprestimo_realizar.php?aba=novo" method="post" class="confirm-form" data-loading>
              <input type="hidden" name="acao" value="confirmar">
              <input type="hidden" name="aluno_id" value="<?= (int) $aluno['id'] ?>">
              <input type="hidden" name="matricula" value="<?= e($aluno['matricula']) ?>">

              <div class="field">
                <span class="field-label">Exemplares disponíveis *</span>
                <div style="display:grid; gap:8px; margin-top:8px; max-height:320px; overflow:auto; padding-right:4px;">
                  <?php foreach ($exemplares_disponiveis as $ex): ?>
                    <label style="display:flex; gap:10px; align-items:flex-start; padding:8px 10px; border:1px solid #e5e7eb; border-radius:8px;">
                      <input type="checkbox" name="exemplar_ids[]" value="<?= (int) $ex['id'] ?>" style="margin-top:4px;">
                      <span>
                        <strong><?= e($ex['titulo']) ?></strong> — <?= e($ex['autor']) ?>
                        <br><span class="muted">Código: <?= e($ex['codigo']) ?></span>
                      </span>
                    </label>
                  <?php endforeach; ?>
                </div>
                <p class="field-hint">Prazo padrão: 14 dias a partir de hoje. Máximo de <?= $slots_disponiveis ?> exemplar(es) nesta operação.</p>
              </div>

              <div class="form-actions">
                <button type="submit" class="btn btn-primary" data-loading-text="Registrando empréstimo...">Confirmar empréstimo</button>
                <a class="btn btn-secondary" href="emprestimo_realizar.php?aba=novo">Cancelar</a>
              </div>
            </form>
          <?php endif; ?>
        </div>
      <?php elseif ($aluno === null): ?>
        <div class="empty-state"><strong>Digite a matrícula para buscar o aluno.</strong></div>
      <?php endif; ?>
    </div>
  </section>

<?php elseif ($aba === 'ativos'): ?>
  <section class="panel" aria-labelledby="ativos-titulo">
    <div class="panel-header">
      <h2 id="ativos-titulo" class="panel-title">Empréstimos ativos</h2>
      <p class="panel-subtitle">Renove (+7 dias, até 3 vezes) ou registre a devolução por exemplar.</p>
    </div>
    <div class="panel-body">
      <?php if ($ativos === []): ?>
        <div class="empty-state"><strong>Nenhum empréstimo ativo no momento.</strong></div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th scope="col">Aluno</th>
                <th scope="col">Livro / Código</th>
                <th scope="col">Emprestado em</th>
                <th scope="col">Prevista</th>
                <th scope="col">Renovações</th>
                <th scope="col">Status</th>
                <th scope="col">Ações</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($ativos as $item): ?>
                <?php $atrasado = today() > $item['data_prevista']; ?>
                <tr>
                  <td><strong><?= e($item['aluno_nome']) ?></strong><br><span class="muted"><?= e($item['matricula']) ?></span></td>
                  <td><strong><?= e($item['livro_titulo']) ?></strong><br><span class="muted">Código: <?= e($item['codigo']) ?></span></td>
                  <td><?= e(format_date($item['data_emprestimo'])) ?></td>
                  <td><?= e(format_date($item['data_prevista'])) ?></td>
                  <td><?= (int) $item['renovacoes_qtd'] ?>/3</td>
                  <td><?= $atrasado ? badge('Atrasado', 'error') : badge('No prazo', 'success') ?></td>
                  <td>
                    <div class="actions-row">
                      <?php if ((int) $item['renovacoes_qtd'] < 3): ?>
                        <form action="emprestimo_realizar.php?aba=ativos" method="post" class="inline-form" data-loading>
                          <input type="hidden" name="acao" value="renovar">
                          <input type="hidden" name="emprestimo_id" value="<?= (int) $item['id'] ?>">
                          <button type="submit" class="btn btn-secondary btn-sm" data-loading-text="Processando...">Renovar +7 dias</button>
                        </form>
                      <?php else: ?>
                        <span class="muted nowrap">Limite 3/3</span>
                      <?php endif; ?>
                      <form action="emprestimo_realizar.php?aba=ativos" method="post" class="inline-form" data-loading data-confirm-devolucao data-aluno="<?= e($item['aluno_nome']) ?>" data-livro="<?= e($item['livro_titulo']) ?>">
                        <input type="hidden" name="acao" value="devolver">
                        <input type="hidden" name="emprestimo_id" value="<?= (int) $item['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm" data-loading-text="Processando...">Devolver</button>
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

<?php else: ?>
  <section class="panel" aria-labelledby="devolvidos-titulo">
    <div class="panel-header">
      <h2 id="devolvidos-titulo" class="panel-title">Devolvidos</h2>
      <p class="panel-subtitle">Histórico de devoluções (somente leitura).</p>
    </div>
    <div class="panel-body">
      <?php if ($devolvidos === []): ?>
        <div class="empty-state"><strong>Nenhum empréstimo devolvido ainda.</strong></div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th scope="col">Aluno</th>
                <th scope="col">Livro / Código</th>
                <th scope="col">Emprestado em</th>
                <th scope="col">Prevista</th>
                <th scope="col">Devolvido em</th>
                <th scope="col">Renovações</th>
                <th scope="col">Resultado</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($devolvidos as $item): ?>
                <?php $com_atraso = $item['data_devolucao'] > $item['data_prevista']; ?>
                <tr>
                  <td><strong><?= e($item['aluno_nome']) ?></strong><br><span class="muted"><?= e($item['matricula']) ?></span></td>
                  <td><strong><?= e($item['livro_titulo']) ?></strong><br><span class="muted">Código: <?= e($item['codigo']) ?></span></td>
                  <td><?= e(format_date($item['data_emprestimo'])) ?></td>
                  <td><?= e(format_date($item['data_prevista'])) ?></td>
                  <td><?= e(format_date($item['data_devolucao'])) ?></td>
                  <td><?= (int) $item['renovacoes_qtd'] ?>/3</td>
                  <td><?= $com_atraso ? badge('Com atraso', 'warning') : badge('No prazo', 'success') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
