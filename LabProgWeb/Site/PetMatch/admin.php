<?php
require_once __DIR__ . '/includes/funcoes.php';

if (empty($_SESSION['admin'])) { redirecionar('login.php'); }

$pdo = db();
const STATUS = [
    'pendente'   => 'Pendente',
    'em_analise' => 'Em análise',
    'aprovada'   => 'Aprovada',
    'recusada'   => 'Recusada',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido()) {
        flash('aviso', 'Sessão expirada. Tente novamente.');
        redirecionar('admin.php');
    }
    $acao = (string) ($_POST['acao'] ?? '');
    $id   = (int) ($_POST['id'] ?? 0);
    $volta = 'admin.php' . (isset(STATUS[$_POST['filtro'] ?? '']) ? '?status=' . $_POST['filtro'] : '');

    try {
        if ($acao === 'status' && isset(STATUS[$_POST['status'] ?? ''])) {
            $novo = $_POST['status'];
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('UPDATE solicitacao_adocao SET status = ? WHERE id_solicitacao = ?');
            $stmt->execute([$novo, $id]);

            if ($novo === 'aprovada') {
                $stmt = $pdo->prepare("UPDATE pet p JOIN solicitacao_adocao s ON s.id_pet = p.id_pet
                                          SET p.status = 'adotado' WHERE s.id_solicitacao = ?");
                $stmt->execute([$id]);
            }
            $pdo->commit();
            flash('aviso', 'Status da solicitação #' . $id . ' atualizado para "' . STATUS[$novo] . '".');
        } elseif ($acao === 'excluir') {
            $stmt = $pdo->prepare('DELETE FROM solicitacao_adocao WHERE id_solicitacao = ?');
            $stmt->execute([$id]);
            flash('aviso', 'Solicitação #' . $id . ' excluída.');
        }
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('PetMatch admin: ' . $ex->getMessage());
        flash('aviso', 'Não foi possível concluir a ação.');
    }
    redirecionar($volta);
}

$filtro = isset(STATUS[$_GET['status'] ?? '']) ? $_GET['status'] : '';

$contagem = array_fill_keys(array_keys(STATUS), 0);
foreach ($pdo->query('SELECT status, COUNT(*) AS n FROM solicitacao_adocao GROUP BY status') as $l) {
    $contagem[$l['status']] = (int) $l['n'];
}

$sql = 'SELECT * FROM vw_solicitacoes' . ($filtro ? ' WHERE status = ?' : '') . ' ORDER BY data_solicitacao DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($filtro ? [$filtro] : []);
$linhas = $stmt->fetchAll();

$aviso = flash('aviso');

$titulo = 'Solicitações – PetMatch Admin';
$pagina = '';
$scripts = [];
include __DIR__ . '/includes/cabecalho.php';
?>
<main><section><div class="wrap">
<div class="admin-bar">
<h2>Solicitações de adoção</h2>
<a class="btn btn-ghost" href="logout.php">Sair</a>
</div>

<?php if ($aviso): ?><div class="alerta alerta-ok" role="status"><?= e($aviso) ?></div><?php endif; ?>

<nav class="resumo" aria-label="Filtrar por status">
<a href="admin.php"<?= $filtro === '' ? ' aria-current="true"' : '' ?>>Todas (<?= array_sum($contagem) ?>)</a>
<?php foreach (STATUS as $chave => $rotulo): ?>
<a href="admin.php?status=<?= e($chave) ?>"<?= $filtro === $chave ? ' aria-current="true"' : '' ?>><?= e($rotulo) ?> (<?= $contagem[$chave] ?>)</a>
<?php endforeach; ?>
</nav>

<?php if (!$linhas): ?>
<p class="vazio">Nenhuma solicitação encontrada.</p>
<?php else: ?>
<div class="tabela-admin"><table>
<caption class="sr-only" style="position:absolute;left:-9999px">Solicitações de adoção</caption>
<thead><tr><th>#</th><th>Data</th><th>Adotante</th><th>Contato</th><th>Cidade / moradia</th><th>Pet</th><th>Motivo</th><th>Status</th><th>Ações</th></tr></thead>
<tbody>
<?php foreach ($linhas as $l): ?>
<tr>
<td><?= (int) $l['id_solicitacao'] ?></td>
<td><?= e(date('d/m/Y H:i', strtotime($l['data_solicitacao']))) ?></td>
<td><?= e($l['adotante']) ?><br><small>CPF <?= e(cpf_mascarado($l['cpf'])) ?></small></td>
<td><?= e($l['email']) ?><br><small><?= e(formatar_telefone($l['telefone'])) ?></small></td>
<td><?= e($l['cidade']) ?><br><small><?= e($l['moradia']) ?> · <?= $l['ja_teve_pets'] ? 'já teve pets' : 'primeiro pet' ?></small></td>
<td><?= $l['pet'] ? e($l['pet']) : '<em>Ainda não sabe</em>' ?></td>
<td><?= e($l['motivo'] ?? '—') ?></td>
<td><span class="status-badge status-<?= e($l['status']) ?>"><?= e(STATUS[$l['status']]) ?></span></td>
<td>
<form method="post" action="admin.php">
<?= csrf_campo() ?>
<input type="hidden" name="acao" value="status">
<input type="hidden" name="id" value="<?= (int) $l['id_solicitacao'] ?>">
<input type="hidden" name="filtro" value="<?= e($filtro) ?>">
<select name="status" aria-label="Novo status da solicitação <?= (int) $l['id_solicitacao'] ?>">
<?php foreach (STATUS as $chave => $rotulo): ?>
<option value="<?= e($chave) ?>"<?= $l['status'] === $chave ? ' selected' : '' ?>><?= e($rotulo) ?></option>
<?php endforeach; ?>
</select>
<button class="btn btn-sm" type="submit">Salvar</button>
</form>
<form method="post" action="admin.php" onsubmit="return confirm('Excluir a solicitação #<?= (int) $l['id_solicitacao'] ?>? Não é possível desfazer.');" style="margin-top:6px">
<?= csrf_campo() ?>
<input type="hidden" name="acao" value="excluir">
<input type="hidden" name="id" value="<?= (int) $l['id_solicitacao'] ?>">
<input type="hidden" name="filtro" value="<?= e($filtro) ?>">
<button class="btn btn-sm btn-perigo" type="submit">Excluir</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
</div></section></main>
<?php include __DIR__ . '/includes/rodape.php'; ?>
