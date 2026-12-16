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
    set_flash('error', 'Livro inválido.', 'Selecione um livro pela lista.');
    redirect('livros.php');
}

function carregar_livro(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, titulo, autor, removido_em, criado_em FROM livros WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $livro = $stmt->fetch();
    return $livro ?: null;
}

$livro = carregar_livro($pdo, $id);
if ($livro === null || $livro['removido_em'] !== null) {
    set_flash('error', 'Livro não encontrado.', 'O registro pode ter sido removido.');
    redirect('livros.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = (string) ($_POST['acao'] ?? '');

    if ($acao === 'excluir_livro') {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT id, removido_em FROM livros WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch();
            if (!$row || $row['removido_em'] !== null) {
                throw new RuntimeException('Livro não encontrado.');
            }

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
            $pdo->prepare('UPDATE exemplares SET removido_em = NOW() WHERE livro_id = :id AND removido_em IS NULL')->execute([':id' => $id]);
            $pdo->commit();
            set_flash('success', 'Livro excluído com sucesso.', 'O registro foi removido do cadastro.');
            redirect('livros.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e instanceof RuntimeException ? $e->getMessage() : 'Não foi possível excluir o livro. Tente novamente.';
            if (!($e instanceof RuntimeException)) {
                error_log('BiblioFácil - erro ao excluir livro: ' . $e->getMessage());
            }
        }
    } elseif ($acao === 'remover_exemplar') {
        $exemplarId = (int) ($_POST['exemplar_id'] ?? 0);
        if ($exemplarId <= 0) {
            $errors[] = 'Exemplar inválido.';
        } else {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('SELECT e.id, e.removido_em, e.livro_id FROM exemplares e WHERE e.id = :id FOR UPDATE');
                $stmt->execute([':id' => $exemplarId]);
                $ex = $stmt->fetch();
                if (!$ex || (int) $ex['livro_id'] !== $id) {
                    throw new RuntimeException('Exemplar não encontrado.');
                }
                if ($ex['removido_em'] !== null) {
                    throw new RuntimeException('Este exemplar já foi removido do catálogo.');
                }
                $ativoStmt = $pdo->prepare('SELECT COUNT(*) FROM emprestimos WHERE exemplar_id = :id AND data_devolucao IS NULL');
                $ativoStmt->execute([':id' => $exemplarId]);
                if ((int) $ativoStmt->fetchColumn() > 0) {
                    throw new RuntimeException('Não é possível remover: este exemplar está emprestado no momento.');
                }
                $pdo->prepare('UPDATE exemplares SET removido_em = NOW() WHERE id = :id')->execute([':id' => $exemplarId]);
                $pdo->commit();
                set_flash('success', 'Exemplar removido do catálogo.', 'O registro foi mantido para histórico.');
                redirect('livro_detalhe.php?id=' . $id);
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = $e instanceof RuntimeException ? $e->getMessage() : 'Não foi possível remover o exemplar. Tente novamente.';
                if (!($e instanceof RuntimeException)) {
                    error_log('BiblioFácil - erro ao remover exemplar: ' . $e->getMessage());
                }
            }
        }
    } elseif ($acao === 'adicionar_exemplares') {
        $quantidade = (int) ($_POST['quantidade'] ?? 0);
        if ($quantidade < 1 || $quantidade > 20) {
            $errors[] = 'Informe uma quantidade válida (1 a 20).';
        } else {
            try {
                $pdo->beginTransaction();
                $codigos = [];
                $insertEx = $pdo->prepare('INSERT INTO exemplares (livro_id, codigo, removido_em) VALUES (:livro_id, :codigo, NULL)');
                for ($i = 0; $i < $quantidade; $i++) {
                    $ok = false;
                    for ($tentativa = 0; $tentativa < 10; $tentativa++) {
                        $codigo = generate_exemplar_code(8);
                        try {
                            $insertEx->execute([':livro_id' => $id, ':codigo' => $codigo]);
                            $codigos[] = $codigo;
                            $ok = true;
                            break;
                        } catch (PDOException $e) {
                            if ($e->getCode() !== '23000') {
                                throw $e;
                            }
                        }
                    }
                    if (!$ok) {
                        throw new RuntimeException('Não foi possível gerar um código único. Tente novamente.');
                    }
                }
                $pdo->commit();
                set_flash('success', 'Exemplar(es) adicionado(s) com sucesso.', 'Códigos: ' . implode(', ', $codigos) . '.');
                redirect('livro_detalhe.php?id=' . $id);
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = $e instanceof RuntimeException ? $e->getMessage() : 'Não foi possível adicionar exemplares. Tente novamente.';
                if (!($e instanceof RuntimeException)) {
                    error_log('BiblioFácil - erro ao adicionar exemplares: ' . $e->getMessage());
                }
            }
        }
    }

    // recarrega após POST com erro
    $livro = carregar_livro($pdo, $id);
    if ($livro === null || $livro['removido_em'] !== null) {
        set_flash('error', 'Livro não encontrado.', 'O registro pode ter sido removido.');
        redirect('livros.php');
    }
}

$stmt = $pdo->prepare(
    'SELECT e.id, e.codigo, e.removido_em,
            EXISTS(SELECT 1 FROM emprestimos em WHERE em.exemplar_id = e.id AND em.data_devolucao IS NULL) AS emprestado_ativo
     FROM exemplares e
     WHERE e.livro_id = :id
     ORDER BY e.removido_em IS NULL DESC, e.codigo ASC'
);
$stmt->execute([':id' => $id]);
$exemplares = $stmt->fetchAll();

$total = count($exemplares);
$disponiveis = 0;
$emprestados = 0;
foreach ($exemplares as $ex) {
    $rem = $ex['removido_em'] !== null;
    $emp = (int) $ex['emprestado_ativo'] === 1;
    if (!$rem && !$emp) { $disponiveis++; }
    if (!$rem && $emp) { $emprestados++; }
}

$active_page = 'livros';
$page_title = 'Detalhes do livro';
require __DIR__ . '/includes/header.php';
?>

<a class="back-link" href="livros.php">
  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M15 19l-7-7 7-7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
  Voltar para a lista
</a>

<div class="page-header-row">
  <div class="page-header">
    <p class="eyebrow">Detalhes</p>
    <h1 class="page-title"><?= e($livro['titulo']) ?></h1>
    <p class="page-subtitle">Informações do livro e seus exemplares.</p>
  </div>
  <div class="page-header-actions">
    <a class="btn btn-primary" href="livro_form.php?id=<?= $id ?>">Editar</a>
    <form action="livro_detalhe.php?id=<?= $id ?>" method="post" class="inline-form" data-confirm="Excluir o livro &quot;<?= e($livro['titulo']) ?>&quot;? Esta ação removerá o livro do cadastro.">
      <input type="hidden" name="id" value="<?= $id ?>">
      <input type="hidden" name="acao" value="excluir_livro">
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

<section class="panel" aria-labelledby="dados-livro">
  <div class="panel-header">
    <h2 id="dados-livro" class="panel-title">Dados do livro</h2>
  </div>
  <div class="panel-body">
    <dl class="detail-list">
      <div><dt>Título</dt><dd><?= e($livro['titulo']) ?></dd></div>
      <div><dt>Autor</dt><dd><?= e($livro['autor']) ?></dd></div>
      <div><dt>Total de exemplares</dt><dd><?= $total ?></dd></div>
      <div><dt>Disponíveis</dt><dd><?= $disponiveis ?></dd></div>
      <div><dt>Emprestados</dt><dd><?= $emprestados ?></dd></div>
    </dl>
  </div>
</section>

<section class="panel" aria-labelledby="exemplares-livro">
  <div class="panel-header panel-header-row">
    <div>
      <h2 id="exemplares-livro" class="panel-title">Exemplares</h2>
      <p class="panel-subtitle">Códigos gerados pelo sistema. Exemplares emprestados não podem ser removidos.</p>
    </div>
    <form action="livro_detalhe.php?id=<?= $id ?>" method="post" class="search-form" data-loading>
      <input type="hidden" name="id" value="<?= $id ?>">
      <input type="hidden" name="acao" value="adicionar_exemplares">
      <label class="sr-only" for="qtd-add">Quantidade</label>
      <input class="input app-input" type="number" id="qtd-add" name="quantidade" min="1" max="20" value="1" style="max-width:120px;" aria-label="Quantidade de exemplares para adicionar">
      <button type="submit" class="btn btn-secondary" data-loading-text="Adicionando...">Adicionar exemplares</button>
    </form>
  </div>
  <div class="panel-body">
    <?php if ($exemplares === []): ?>
      <div class="empty-state">
        <strong>Nenhum exemplar cadastrado para este livro.</strong>
        <p>Use o botão acima para adicionar exemplares.</p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Código</th>
              <th scope="col">Status</th>
              <th scope="col" class="col-actions">Ações</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($exemplares as $ex): ?>
              <?php $removido = $ex['removido_em'] !== null; $emprestado = (int) $ex['emprestado_ativo'] === 1; ?>
              <tr>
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
                <td class="col-actions">
                  <?php if (!$removido && !$emprestado): ?>
                    <div class="icon-actions">
                      <form action="livro_detalhe.php?id=<?= $id ?>" method="post" class="inline-form" data-confirm="Remover este exemplar do catálogo? O registro será mantido para histórico.">
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <input type="hidden" name="acao" value="remover_exemplar">
                        <input type="hidden" name="exemplar_id" value="<?= (int) $ex['id'] ?>">
                        <button type="submit" class="icon-action icon-action-danger" title="Remover exemplar" aria-label="Remover exemplar <?= e($ex['codigo']) ?>">
                          <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16M9 7V5h6v2M6 7l1 13h10l1-13M10 11v6m4-6v6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                      </form>
                    </div>
                  <?php else: ?>
                    <span class="muted">—</span>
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
