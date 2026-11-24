<?php
require_once __DIR__ . '/includes/funcoes.php';

if (!empty($_SESSION['admin'])) { redirecionar('admin.php'); }

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim((string) ($_POST['usuario'] ?? ''));
    $senha   = (string) ($_POST['senha'] ?? '');
    if (!csrf_valido()) {
        $erro = 'Sessão expirada. Tente novamente.';
    } elseif (hash_equals(ADMIN_USER, $usuario) && password_verify($senha, ADMIN_HASH)) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        redirecionar('admin.php');
    } else {
        $erro = 'Usuário ou senha incorretos.';
    }
}

$titulo = 'Entrar – PetMatch Admin';
$pagina = '';
$scripts = [];
include __DIR__ . '/includes/cabecalho.php';
?>
<main><section><div class="wrap">
<h2>Área da ONG</h2>
<?php if ($erro): ?><div class="alerta alerta-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
<form class="form-login" method="post" action="login.php">
<?= csrf_campo() ?>
<div class="campo"><label for="usuario">Usuário</label><input type="text" id="usuario" name="usuario" autocomplete="username" required></div>
<div class="campo"><label for="senha">Senha</label><input type="password" id="senha" name="senha" autocomplete="current-password" required></div>
<button class="btn" type="submit">Entrar</button>
</form>
</div></section></main>
<?php include __DIR__ . '/includes/rodape.php'; ?>
