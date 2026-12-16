<?php
declare(strict_types=1);

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

require_login();

$pdo = require __DIR__ . '/config/db.php';
$flash = get_flash();

$old = ['nome' => '', 'matricula' => '', 'email' => '', 'telefone' => '', 'curso' => ''];
$errors = [];
$resultado = null;
$mensagem_busca = null;
$emprestimos_ativos = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = [
        'nome' => trim((string) ($_POST['nome'] ?? '')),
        'matricula' => trim((string) ($_POST['matricula'] ?? '')),
        'email' => trim((string) ($_POST['email'] ?? '')),
        'telefone' => trim((string) ($_POST['telefone'] ?? '')),
        'curso' => trim((string) ($_POST['curso'] ?? '')),
    ];

    if ($old['nome'] === '') { $errors[] = 'Informe o nome.'; }
    if ($old['matricula'] === '') { $errors[] = 'Informe a matrícula.'; }
    if ($old['email'] === '' || filter_var($old['email'], FILTER_VALIDATE_EMAIL) === false) { $errors[] = 'Informe um e-mail válido.'; }
    if ($old['telefone'] === '') { $errors[] = 'Informe o telefone.'; }
    if ($old['curso'] === '') { $errors[] = 'Informe o curso.'; }

    if ($errors === []) {
        try {
            $check = $pdo->prepare('SELECT id FROM alunos WHERE matricula = :matricula LIMIT 1');
            $check->execute([':matricula' => $old['matricula']]);
            if ($check->fetch()) {
                $errors[] = 'Já existe um aluno com esta matrícula.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO alunos (nome, matricula, email, telefone, curso, bloqueado_ate, removido_em)
                     VALUES (:nome, :matricula, :email, :telefone, :curso, NULL, NULL)'
                );
                $stmt->execute([
                    ':nome' => $old['nome'],
                    ':matricula' => $old['matricula'],
                    ':email' => $old['email'],
                    ':telefone' => $old['telefone'],
                    ':curso' => $old['curso'],
                ]);
                set_flash('success', 'Aluno cadastrado com sucesso.', 'Use a consulta por matrícula para ver a ficha do aluno.');
                redirect('alunos.php');
            }
        } catch (PDOException $e) {
            error_log('BiblioFácil - erro ao cadastrar aluno: ' . $e->getMessage());
            $errors[] = 'Não foi possível cadastrar o aluno. Tente novamente.';
        }
    }
}

$matricula_busca = trim((string) ($_GET['matricula'] ?? ''));
if ($matricula_busca !== '') {
    try {
        $stmt = $pdo->prepare(
            'SELECT id, nome, matricula, email, telefone, curso, bloqueado_ate
             FROM alunos
             WHERE matricula = :matricula AND removido_em IS NULL
             LIMIT 1'
        );
        $stmt->execute([':matricula' => $matricula_busca]);
        $resultado = $stmt->fetch() ?: null;

        if ($resultado === null) {
            $mensagem_busca = ['type' => 'error', 'title' => 'Aluno não encontrado para a matrícula informada.', 'text' => 'Confira a matrícula digitada.'];
        } else {
            $ativosStmt = $pdo->prepare(
                'SELECT em.id, em.data_emprestimo, em.data_prevista, em.renovacoes_qtd,
                        ex.codigo, l.titulo, l.autor
                 FROM emprestimos em
                 JOIN exemplares ex ON ex.id = em.exemplar_id
                 JOIN livros l ON l.id = ex.livro_id
                 WHERE em.aluno_id = :aluno_id AND em.data_devolucao IS NULL
                 ORDER BY em.data_prevista ASC, em.id ASC'
            );
            $ativosStmt->execute([':aluno_id' => (int) $resultado['id']]);
            $emprestimos_ativos = $ativosStmt->fetchAll();

            if (is_blocked($resultado['bloqueado_ate'] ?: null)) {
                $mensagem_busca = [
                    'type' => 'warning',
                    'title' => 'Aluno com bloqueio ativo até ' . format_date($resultado['bloqueado_ate']) . '.',
                    'text' => 'Não pode realizar novos empréstimos nem renovações até esta data.',
                ];
            } else {
                $mensagem_busca = ['type' => 'info', 'title' => 'Aluno sem bloqueio ativo.', 'text' => 'Pode realizar empréstimos, se houver exemplar disponível e limite não atingido.'];
            }
        }
    } catch (PDOException $e) {
        error_log('BiblioFácil - erro ao consultar aluno: ' . $e->getMessage());
        $mensagem_busca = ['type' => 'error', 'title' => 'Não foi possível consultar o aluno.', 'text' => 'Tente novamente em instantes.'];
    }
}

$active_page = 'alunos';
$page_title = 'Alunos';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <p class="eyebrow">Cadastro e consulta</p>
  <h1 class="page-title">Alunos</h1>
  <p class="page-subtitle">Cadastre alunos e consulte a situação por matrícula.</p>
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

<section class="panel" aria-labelledby="cadastrar-aluno-titulo">
  <div class="panel-header">
    <h2 id="cadastrar-aluno-titulo" class="panel-title">Cadastrar aluno</h2>
    <p class="panel-subtitle">Campos com <span class="required">*</span> são obrigatórios. A matrícula é imutável após o cadastro.</p>
  </div>
  <div class="panel-body">
    <form action="alunos.php" method="post" class="form-grid" data-loading>
      <div class="field">
        <label class="field-label" for="nome">Nome *</label>
        <input class="input app-input" type="text" id="nome" name="nome" value="<?= e($old['nome']) ?>" placeholder="Ex.: Ana Beatriz Souza" required>
      </div>
      <div class="field">
        <label class="field-label" for="matricula">Matrícula *</label>
        <input class="input app-input" type="text" id="matricula" name="matricula" value="<?= e($old['matricula']) ?>" placeholder="Ex.: 202400112" required aria-describedby="matricula-ajuda">
        <p id="matricula-ajuda" class="field-hint">Informada manualmente. Não pode ser alterada depois.</p>
      </div>
      <div class="field">
        <label class="field-label" for="email">E-mail *</label>
        <input class="input app-input" type="email" id="email" name="email" value="<?= e($old['email']) ?>" placeholder="Ex.: nome@aluno.uf.br" required>
      </div>
      <div class="field">
        <label class="field-label" for="telefone">Telefone *</label>
        <input class="input app-input" type="text" id="telefone" name="telefone" value="<?= e($old['telefone']) ?>" placeholder="Ex.: (11) 90000-0000" required>
      </div>
      <div class="field">
        <label class="field-label" for="curso">Curso *</label>
        <input class="input app-input" type="text" id="curso" name="curso" value="<?= e($old['curso']) ?>" placeholder="Ex.: Pedagogia" required>
      </div>
      <div class="form-actions form-actions-end">
        <button type="submit" class="btn btn-primary" data-loading-text="Salvando...">Cadastrar aluno</button>
        <button type="reset" class="btn btn-secondary">Limpar</button>
      </div>
    </form>
  </div>
</section>

<section class="panel" aria-labelledby="consultar-aluno-titulo">
  <div class="panel-header">
    <h2 id="consultar-aluno-titulo" class="panel-title">Consultar aluno</h2>
    <p class="panel-subtitle">Digite a matrícula para localizar o aluno.</p>
  </div>
  <div class="panel-body">
    <form action="alunos.php" method="get" class="search-form" data-loading>
      <label class="sr-only" for="matricula-busca">Matrícula do aluno</label>
      <input class="input app-input" type="search" id="matricula-busca" name="matricula" value="<?= e($matricula_busca) ?>" placeholder="Ex.: 202400112">
      <button type="submit" class="btn btn-primary" data-loading-text="Buscando...">Buscar</button>
      <?php if ($matricula_busca !== ''): ?>
        <a class="btn btn-secondary" href="alunos.php">Limpar</a>
      <?php endif; ?>
    </form>

    <?php if ($matricula_busca === ''): ?>
      <div class="empty-state"><strong>Digite a matrícula para consultar.</strong></div>
    <?php else: ?>
      <?php if ($mensagem_busca !== null): ?>
        <div class="alert-area"><?= render_alert($mensagem_busca['type'], $mensagem_busca['title'], $mensagem_busca['text']) ?></div>
      <?php endif; ?>

      <?php if ($resultado !== null): ?>
        <div class="student-card">
          <div class="student-card-head">
            <h3><?= e($resultado['nome']) ?></h3>
            <?php if (is_blocked($resultado['bloqueado_ate'] ?: null)): ?>
              <?= badge('Bloqueado até ' . format_date($resultado['bloqueado_ate']), 'warning') ?>
            <?php else: ?>
              <?= badge('Sem bloqueio', 'success') ?>
            <?php endif; ?>
          </div>
          <dl class="detail-list">
            <div><dt>Matrícula</dt><dd><?= e($resultado['matricula']) ?></dd></div>
            <div><dt>E-mail</dt><dd><?= e($resultado['email']) ?></dd></div>
            <div><dt>Telefone</dt><dd><?= e($resultado['telefone']) ?></dd></div>
            <div><dt>Curso</dt><dd><?= e($resultado['curso']) ?></dd></div>
            <div><dt>Bloqueio</dt><dd><?= is_blocked($resultado['bloqueado_ate'] ?: null) ? 'Ativo até ' . format_date($resultado['bloqueado_ate']) : 'Sem bloqueio ativo' ?></dd></div>
          </dl>
        </div>

        <div style="margin-top:16px;">
          <h3 class="panel-title" style="font-size:1rem; margin-bottom:8px;">Empréstimos ativos</h3>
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
                      <td><?= e($emp['codigo']) ?></td>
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
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
