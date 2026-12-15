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
$acao = (string) ($_POST['acao'] ?? '');

if ($acao === 'buscar_aluno') {
    $matricula = trim((string) ($_POST['matricula'] ?? ''));
    if ($matricula === '') {
        $erro = ['type' => 'error', 'title' => 'Informe a matrícula do aluno.', 'text' => 'Digite a matrícula para buscar.'];
    } else {
        $stmt = $pdo->prepare('SELECT id, nome, matricula, email, bloqueado_ate FROM alunos WHERE matricula = :matricula LIMIT 1');
        $stmt->execute([':matricula' => $matricula]);
        $aluno = $stmt->fetch() ?: null;

        if ($aluno === null) {
            $erro = ['type' => 'error', 'title' => 'Aluno não encontrado.', 'text' => 'Confira a matrícula digitada.'];
        } elseif (is_blocked($aluno['bloqueado_ate'] ?: null)) {
            $erro = [
                'type' => 'error',
                'title' => 'Empréstimo impedido: aluno bloqueado até ' . format_date($aluno['bloqueado_ate']) . '.',
                'text' => 'Não é possível registrar novos empréstimos até esta data.',
            ];
        }
    }
} elseif ($acao === 'confirmar') {
    $aluno_id = (int) ($_POST['aluno_id'] ?? 0);
    $livro_id = (int) ($_POST['livro_id'] ?? 0);

    if ($aluno_id <= 0) {
        $erro = ['type' => 'error', 'title' => 'Selecione um aluno.', 'text' => 'Busque o aluno pelo passo 1.'];
    } elseif ($livro_id <= 0) {
        $erro = ['type' => 'error', 'title' => 'Selecione um livro disponível.', 'text' => 'Escolha um livro da lista para confirmar.'];
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('SELECT id, nome, matricula, email, bloqueado_ate FROM alunos WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $aluno_id]);
            $alunoBloqueio = $stmt->fetch() ?: null;

            if ($alunoBloqueio === null) {
                throw new RuntimeException('Aluno não encontrado.');
            }
            if (is_blocked($alunoBloqueio['bloqueado_ate'] ?: null)) {
                throw new RuntimeException('Empréstimo impedido: aluno bloqueado até ' . format_date($alunoBloqueio['bloqueado_ate']) . '.');
            }

            $stmt = $pdo->prepare('SELECT id, titulo, disponivel FROM livros WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $livro_id]);
            $livro = $stmt->fetch() ?: null;

            if ($livro === null) {
                throw new RuntimeException('Livro não encontrado.');
            }
            if ((int) $livro['disponivel'] !== 1) {
                throw new RuntimeException('Este livro não está disponível para empréstimo.');
            }

            $hoje = today();
            $prevista = add_days($hoje, 14);

            $insert = $pdo->prepare('INSERT INTO emprestimos (aluno_id, livro_id, data_emprestimo, data_prevista, data_devolucao, renovacoes) VALUES (:aluno, :livro, :emprestimo, :prevista, NULL, 0)');
            $insert->execute([
                ':aluno' => $aluno_id,
                ':livro' => $livro_id,
                ':emprestimo' => $hoje,
                ':prevista' => $prevista,
            ]);

            $update = $pdo->prepare('UPDATE livros SET disponivel = 0 WHERE id = :id');
            $update->execute([':id' => $livro_id]);

            $pdo->commit();

            set_flash('success', 'Empréstimo registrado com sucesso.', 'Devolução prevista: ' . format_date($prevista) . ' (14 dias).');
            redirect('emprestimos.php?aba=ativos');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof RuntimeException) {
                $erro = ['type' => 'error', 'title' => $e->getMessage(), 'text' => 'Atualize a página e tente novamente.'];
            } else {
                error_log('BiblioFácil - erro ao registrar empréstimo: ' . $e->getMessage());
                $erro = ['type' => 'error', 'title' => 'Não foi possível registrar o empréstimo.', 'text' => 'Tente novamente em instantes.'];
            }
        }

        $stmt = $pdo->prepare('SELECT id, nome, matricula, email, bloqueado_ate FROM alunos WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $aluno_id]);
        $aluno = $stmt->fetch() ?: null;
        $matricula = $aluno['matricula'] ?? '';
    }
} elseif ($acao === 'renovar') {
    $id = (int) ($_POST['emprestimo_id'] ?? 0);
    $aba = 'ativos';

    if ($id <= 0) {
        $erro = ['type' => 'error', 'title' => 'Não foi possível renovar.', 'text' => 'Empréstimo inválido.'];
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT id, data_devolucao, data_prevista, renovacoes FROM emprestimos WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch() ?: null;

            if ($row === null) {
                throw new RuntimeException('Empréstimo não encontrado.');
            }
            if ($row['data_devolucao'] !== null) {
                throw new RuntimeException('Não é possível renovar um empréstimo já devolvido.');
            }
            if ((int) $row['renovacoes'] >= 3) {
                throw new RuntimeException('Não é possível renovar: limite de 3 renovações atingido.');
            }

            $nova_prevista = add_days((string) $row['data_prevista'], 7);
            $update = $pdo->prepare('UPDATE emprestimos SET data_prevista = :nova, renovacoes = renovacoes + 1 WHERE id = :id');
            $update->execute([':nova' => $nova_prevista, ':id' => $id]);

            $pdo->commit();

            set_flash('success', 'Empréstimo renovado.', 'Nova data prevista: ' . format_date($nova_prevista) . ' (renovação ' . ((int) $row['renovacoes'] + 1) . '/3).');
            redirect('emprestimos.php?aba=ativos');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof RuntimeException) {
                $erro = ['type' => 'error', 'title' => $e->getMessage(), 'text' => 'Verifique a situação do empréstimo.'];
            } else {
                error_log('BiblioFácil - erro ao renovar: ' . $e->getMessage());
                $erro = ['type' => 'error', 'title' => 'Não foi possível concluir a operação.', 'text' => 'Atualize a página e tente novamente.'];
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
                'SELECT e.id, e.livro_id, e.data_prevista, e.data_devolucao, a.id AS aluno_id, a.bloqueado_ate
                 FROM emprestimos e
                 JOIN alunos a ON a.id = e.aluno_id
                 WHERE e.id = :id FOR UPDATE'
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
            $update = $pdo->prepare('UPDATE emprestimos SET data_devolucao = :hoje WHERE id = :id');
            $update->execute([':hoje' => $hoje, ':id' => $id]);

            $libera = $pdo->prepare('UPDATE livros SET disponivel = 1 WHERE id = :id');
            $libera->execute([':id' => $row['livro_id']]);

            if ($hoje > $row['data_prevista']) {
                $novo_bloqueio = add_days($hoje, 7);
                $atual = $row['bloqueado_ate'];
                $efetivo = ($atual === null || $atual === '' || $novo_bloqueio > $atual) ? $novo_bloqueio : $atual;

                $bloqueia = $pdo->prepare('UPDATE alunos SET bloqueado_ate = :bloqueio WHERE id = :id');
                $bloqueia->execute([':bloqueio' => $efetivo, ':id' => $row['aluno_id']]);

                $titulo = 'Devolução registrada com atraso. Aluno bloqueado até ' . format_date($efetivo) . '.';
                $texto = 'O livro foi liberado e o bloqueio de 7 dias foi aplicado.';
            } else {
                $titulo = 'Devolução registrada com sucesso. Livro disponível.';
                $texto = 'Não há bloqueio porque a devolução foi feita no prazo.';
            }

            $pdo->commit();

            set_flash('success', $titulo, $texto);
            redirect('emprestimos.php?aba=ativos');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof RuntimeException) {
                $erro = ['type' => 'error', 'title' => $e->getMessage(), 'text' => 'Verifique a situação do empréstimo.'];
            } else {
                error_log('BiblioFácil - erro ao devolver: ' . $e->getMessage());
                $erro = ['type' => 'error', 'title' => 'Não foi possível concluir a operação.', 'text' => 'Atualize a página e tente novamente.'];
            }
        }
    }
}

$livros_disponiveis = $pdo->query('SELECT id, titulo, autor FROM livros WHERE disponivel = 1 ORDER BY titulo ASC')->fetchAll();

$ativos = $pdo->query(
    'SELECT e.id, e.data_emprestimo, e.data_prevista, e.renovacoes,
            a.nome AS aluno_nome, a.matricula,
            l.titulo AS livro_titulo
     FROM emprestimos e
     JOIN alunos a ON a.id = e.aluno_id
     JOIN livros l ON l.id = e.livro_id
     WHERE e.data_devolucao IS NULL
     ORDER BY e.data_prevista ASC, e.id ASC'
)->fetchAll();

$devolvidos = $pdo->query(
    'SELECT e.id, e.data_emprestimo, e.data_prevista, e.data_devolucao, e.renovacoes,
            a.nome AS aluno_nome, a.matricula,
            l.titulo AS livro_titulo
     FROM emprestimos e
     JOIN alunos a ON a.id = e.aluno_id
     JOIN livros l ON l.id = e.livro_id
     WHERE e.data_devolucao IS NOT NULL
     ORDER BY e.data_devolucao DESC, e.id DESC'
)->fetchAll();

$active_page = 'emprestimos';
$page_title = 'Empréstimos';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <p class="eyebrow">Empréstimos &gt; <?= $aba === 'novo' ? 'Novo empréstimo' : ($aba === 'ativos' ? 'Ativos' : 'Devolvidos') ?></p>
  <h1 class="page-title">Empréstimos</h1>
  <p class="page-subtitle">Registre empréstimos, renove o prazo e registre devoluções.</p>
</div>

<div class="alert-area">
  <?php if ($erro !== null): ?>
    <?= render_alert($erro['type'], $erro['title'], $erro['text']) ?>
  <?php elseif ($flash !== null): ?>
    <?= render_alert($flash['type'], $flash['title'], $flash['text']) ?>
  <?php endif; ?>
</div>

<nav class="tabs" aria-label="Seções de empréstimos">
  <a class="tab-link<?= $aba === 'novo' ? ' active' : '' ?>" href="emprestimos.php?aba=novo"<?= $aba === 'novo' ? ' aria-current="page"' : '' ?>>Novo empréstimo</a>
  <a class="tab-link<?= $aba === 'ativos' ? ' active' : '' ?>" href="emprestimos.php?aba=ativos"<?= $aba === 'ativos' ? ' aria-current="page"' : '' ?>>Ativos <span class="tab-count"><?= count($ativos) ?></span></a>
  <a class="tab-link<?= $aba === 'devolvidos' ? ' active' : '' ?>" href="emprestimos.php?aba=devolvidos"<?= $aba === 'devolvidos' ? ' aria-current="page"' : '' ?>>Devolvidos</a>
</nav>

<?php if ($aba === 'novo'): ?>
  <section class="panel" aria-labelledby="novo-emprestimo-titulo">
    <div class="panel-header">
      <h2 id="novo-emprestimo-titulo" class="panel-title">Novo empréstimo</h2>
      <p class="panel-subtitle">Passo 1: identifique o aluno. Passo 2: escolha um livro disponível.</p>
    </div>
    <div class="panel-body">
      <div class="step-block">
        <h3 class="step-title"><span class="step-number">1</span> Identificar aluno</h3>
        <form action="emprestimos.php?aba=novo" method="post" class="search-form" data-loading>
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
                <?= badge('Livre', 'success') ?>
              <?php endif; ?>
            </div>
            <dl class="detail-list">
              <div><dt>Matrícula</dt><dd><?= e($aluno['matricula']) ?></dd></div>
              <div><dt>E-mail</dt><dd><?= e($aluno['email']) ?></dd></div>
            </dl>
          </div>
        <?php endif; ?>
      </div>

      <?php if ($aluno !== null && !is_blocked($aluno['bloqueado_ate'] ?: null)): ?>
        <div class="step-block">
          <h3 class="step-title"><span class="step-number">2</span> Escolher livro e confirmar</h3>

          <?php if ($livros_disponiveis === []): ?>
            <?= render_alert('warning', 'Nenhum livro disponível no momento.', 'Cadastre um livro ou aguarde uma devolução.') ?>
          <?php else: ?>
            <form action="emprestimos.php?aba=novo" method="post" class="confirm-form" data-loading>
              <input type="hidden" name="acao" value="confirmar">
              <input type="hidden" name="aluno_id" value="<?= (int) $aluno['id'] ?>">
              <div class="field">
                <label class="field-label" for="livro_id">Livro disponível *</label>
                <select class="select app-input" id="livro_id" name="livro_id" required aria-required="true">
                  <option value="">Selecione um livro</option>
                  <?php foreach ($livros_disponiveis as $livro): ?>
                    <option value="<?= (int) $livro['id'] ?>"><?= e($livro['titulo']) ?> — <?= e($livro['autor']) ?></option>
                  <?php endforeach; ?>
                </select>
                <p class="field-hint">Prazo padrão: 14 dias.</p>
              </div>
              <div class="form-actions">
                <button type="submit" class="btn btn-primary" data-loading-text="Registrando empréstimo...">Confirmar empréstimo</button>
                <a class="btn btn-secondary" href="emprestimos.php?aba=novo">Cancelar</a>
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
      <p class="panel-subtitle">Renove (+7 dias, até 3 vezes) ou registre a devolução.</p>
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
                <th scope="col">Livro</th>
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
                  <td><?= e($item['livro_titulo']) ?></td>
                  <td><?= e(format_date($item['data_emprestimo'])) ?></td>
                  <td><?= e(format_date($item['data_prevista'])) ?></td>
                  <td><?= (int) $item['renovacoes'] ?>/3</td>
                  <td><?= $atrasado ? badge('Atrasado', 'error') : badge('No prazo', 'success') ?></td>
                  <td>
                    <div class="actions-row">
                      <?php if ((int) $item['renovacoes'] < 3): ?>
                        <form action="emprestimos.php?aba=ativos" method="post" class="inline-form" data-loading>
                          <input type="hidden" name="acao" value="renovar">
                          <input type="hidden" name="emprestimo_id" value="<?= (int) $item['id'] ?>">
                          <button type="submit" class="btn btn-secondary btn-sm" data-loading-text="Processando...">Renovar +7 dias</button>
                        </form>
                      <?php else: ?>
                        <span class="muted nowrap">Limite 3/3</span>
                      <?php endif; ?>
                      <form action="emprestimos.php?aba=ativos" method="post" class="inline-form" data-loading data-confirm-devolucao data-aluno="<?= e($item['aluno_nome']) ?>" data-livro="<?= e($item['livro_titulo']) ?>">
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

        <div class="mobile-list">
          <?php foreach ($ativos as $item): ?>
            <?php $atrasado = today() > $item['data_prevista']; ?>
            <article class="mobile-card">
              <div class="mobile-card-head">
                <strong><?= e($item['aluno_nome']) ?></strong>
                <?= $atrasado ? badge('Atrasado', 'error') : badge('No prazo', 'success') ?>
              </div>
              <dl class="detail-list">
                <div><dt>Livro</dt><dd><?= e($item['livro_titulo']) ?></dd></div>
                <div><dt>Matrícula</dt><dd><?= e($item['matricula']) ?></dd></div>
                <div><dt>Emprestado em</dt><dd><?= e(format_date($item['data_emprestimo'])) ?></dd></div>
                <div><dt>Prevista</dt><dd><?= e(format_date($item['data_prevista'])) ?></dd></div>
                <div><dt>Renovações</dt><dd><?= (int) $item['renovacoes'] ?>/3</dd></div>
              </dl>
              <div class="actions-row">
                <?php if ((int) $item['renovacoes'] < 3): ?>
                  <form action="emprestimos.php?aba=ativos" method="post" class="inline-form" data-loading>
                    <input type="hidden" name="acao" value="renovar">
                    <input type="hidden" name="emprestimo_id" value="<?= (int) $item['id'] ?>">
                    <button type="submit" class="btn btn-secondary btn-sm" data-loading-text="Processando...">Renovar +7 dias</button>
                  </form>
                <?php else: ?>
                  <span class="muted nowrap">Limite 3/3</span>
                <?php endif; ?>
                <form action="emprestimos.php?aba=ativos" method="post" class="inline-form" data-loading data-confirm-devolucao data-aluno="<?= e($item['aluno_nome']) ?>" data-livro="<?= e($item['livro_titulo']) ?>">
                  <input type="hidden" name="acao" value="devolver">
                  <input type="hidden" name="emprestimo_id" value="<?= (int) $item['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm" data-loading-text="Processando...">Devolver</button>
                </form>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

<?php else: ?>
  <section class="panel" aria-labelledby="devolvidos-titulo">
    <div class="panel-header">
      <h2 id="devolvidos-titulo" class="panel-title">Devolvidos</h2>
      <p class="panel-subtitle">Histórico mínimo, somente leitura.</p>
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
                <th scope="col">Livro</th>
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
                  <td><?= e($item['livro_titulo']) ?></td>
                  <td><?= e(format_date($item['data_emprestimo'])) ?></td>
                  <td><?= e(format_date($item['data_prevista'])) ?></td>
                  <td><?= e(format_date($item['data_devolucao'])) ?></td>
                  <td><?= (int) $item['renovacoes'] ?>/3</td>
                  <td><?= $com_atraso ? badge('Com atraso', 'warning') : badge('No prazo', 'success') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="mobile-list">
          <?php foreach ($devolvidos as $item): ?>
            <?php $com_atraso = $item['data_devolucao'] > $item['data_prevista']; ?>
            <article class="mobile-card">
              <div class="mobile-card-head">
                <strong><?= e($item['aluno_nome']) ?></strong>
                <?= $com_atraso ? badge('Com atraso', 'warning') : badge('No prazo', 'success') ?>
              </div>
              <dl class="detail-list">
                <div><dt>Livro</dt><dd><?= e($item['livro_titulo']) ?></dd></div>
                <div><dt>Matrícula</dt><dd><?= e($item['matricula']) ?></dd></div>
                <div><dt>Emprestado em</dt><dd><?= e(format_date($item['data_emprestimo'])) ?></dd></div>
                <div><dt>Prevista</dt><dd><?= e(format_date($item['data_prevista'])) ?></dd></div>
                <div><dt>Devolvido em</dt><dd><?= e(format_date($item['data_devolucao'])) ?></dd></div>
                <div><dt>Renovações</dt><dd><?= (int) $item['renovacoes'] ?>/3</dd></div>
              </dl>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
