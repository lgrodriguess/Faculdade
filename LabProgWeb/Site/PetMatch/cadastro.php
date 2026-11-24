<?php
require_once __DIR__ . '/includes/funcoes.php';

$pdo = db();
$moradias = $pdo->query('SELECT id_moradia, descricao FROM tipo_moradia ORDER BY id_moradia')->fetchAll();
$pets = $pdo->query("SELECT slug, nome FROM pet WHERE status = 'disponivel' ORDER BY id_pet")->fetchAll();

$ok     = flash('ok');
$erros  = flash('erros') ?? [];
$antigo = flash('antigo') ?? [];

$v = fn(string $campo, string $padrao = '') => (string) ($antigo[$campo] ?? $padrao);
$petEscolhido = $v('pet', (string) ($_GET['pet'] ?? ''));
$jaTevePets = $v('pets', 'sim');
$moradiaEscolhida = (int) $v('moradia', (string) ($moradias[0]['id_moradia'] ?? 1));

$campoErro = fn(string $id) => isset($erros[$id]) ? ' invalido' : '';

$titulo = 'Pré-cadastro – PetMatch';
$pagina = 'adotar';
$scripts = ['assets/js/script.js'];
include __DIR__ . '/includes/cabecalho.php';
?>
<main><section><div class="wrap">
<h2>Pré-cadastro de adotante</h2>

<div class="alerta alerta-erro" id="alerta-erro" role="alert"><?php if ($erros): ?>Não foi possível salvar o pré-cadastro. Corrija os campos destacados:<ul><?php foreach ($erros as $msg): ?><li><?= e($msg) ?></li><?php endforeach; ?></ul><?php endif; ?></div>
<div class="alerta alerta-ok" id="alerta-ok" role="status"><?= e($ok) ?></div>

<form id="form-adocao" action="processar.php" method="post">
<?= csrf_campo() ?>
<fieldset><legend>Seus dados</legend>
<div class="campo<?= $campoErro('nome') ?>">
<label for="nome">Nome completo</label>
<input type="text" id="nome" name="nome" value="<?= e($v('nome')) ?>" maxlength="120" autocomplete="name" required aria-describedby="erro-nome">
<small class="erro" id="erro-nome"><?= e($erros['nome'] ?? '') ?></small>
</div>
<div class="campo<?= $campoErro('email') ?>">
<label for="email">E-mail</label>
<input type="email" id="email" name="email" value="<?= e($v('email')) ?>" maxlength="120" autocomplete="email" placeholder="nome@exemplo.com" required aria-describedby="erro-email">
<small class="erro" id="erro-email"><?= e($erros['email'] ?? '') ?></small>
</div>
<div class="campo<?= $campoErro('cpf') ?>">
<label for="cpf">CPF</label>
<input type="text" id="cpf" name="cpf" value="<?= e($v('cpf')) ?>" inputmode="numeric" maxlength="14" placeholder="000.000.000-00" autocomplete="off" required aria-describedby="dica-cpf erro-cpf">
<small class="dica" id="dica-cpf">Usado apenas para identificar o termo de adoção.</small>
<small class="erro" id="erro-cpf"><?= e($erros['cpf'] ?? '') ?></small>
</div>
<div class="campo<?= $campoErro('nascimento') ?>">
<label for="nascimento">Data de nascimento</label>
<input type="date" id="nascimento" name="nascimento" value="<?= e($v('nascimento')) ?>" autocomplete="bday" required aria-describedby="dica-nascimento erro-nascimento">
<small class="dica" id="dica-nascimento">É preciso ter 18 anos ou mais para adotar.</small>
<small class="erro" id="erro-nascimento"><?= e($erros['nascimento'] ?? '') ?></small>
</div>
<div class="campo<?= $campoErro('telefone') ?>">
<label for="telefone">Telefone (opcional)</label>
<input type="tel" id="telefone" name="telefone" value="<?= e($v('telefone')) ?>" inputmode="tel" maxlength="15" autocomplete="tel-national" placeholder="(32) 90000-0000" aria-describedby="erro-telefone">
<small class="erro" id="erro-telefone"><?= e($erros['telefone'] ?? '') ?></small>
</div>
<div class="campo<?= $campoErro('cidade') ?>">
<label for="cidade">Cidade</label>
<input type="text" id="cidade" name="cidade" value="<?= e($v('cidade')) ?>" maxlength="80" autocomplete="address-level2" required aria-describedby="erro-cidade">
<small class="erro" id="erro-cidade"><?= e($erros['cidade'] ?? '') ?></small>
</div>
</fieldset>
<fieldset><legend>Sobre a adoção</legend>
<div class="campo<?= $campoErro('pet') ?>">
<label for="pet">Pet de interesse</label>
<select id="pet" name="pet">
<?php foreach ($pets as $p): ?>
<option value="<?= e($p['slug']) ?>"<?= $petEscolhido === $p['slug'] ? ' selected' : '' ?>><?= e($p['nome']) ?></option>
<?php endforeach; ?>
<option value=""<?= $petEscolhido === '' || !in_array($petEscolhido, array_column($pets, 'slug'), true) ? ' selected' : '' ?>>Ainda não sei</option>
</select>
<small class="erro" id="erro-pet"><?= e($erros['pet'] ?? '') ?></small>
</div>
<div class="campo<?= $campoErro('moradia') ?>">
<label for="moradia">Onde você mora?</label>
<select id="moradia" name="moradia">
<?php foreach ($moradias as $m): ?>
<option value="<?= (int) $m['id_moradia'] ?>"<?= $moradiaEscolhida === (int) $m['id_moradia'] ? ' selected' : '' ?>><?= e($m['descricao']) ?></option>
<?php endforeach; ?>
</select>
<small class="erro" id="erro-moradia"><?= e($erros['moradia'] ?? '') ?></small>
</div>
<div class="row" role="group" aria-label="Já teve pets?">
<span>Já teve pets?</span>
<label><input type="radio" name="pets" value="sim"<?= $jaTevePets === 'nao' ? '' : ' checked' ?>> Sim</label>
<label><input type="radio" name="pets" value="nao"<?= $jaTevePets === 'nao' ? ' checked' : '' ?>> Não</label>
</div>
<div class="campo<?= $campoErro('motivo') ?>">
<label for="motivo">Por que quer adotar?</label>
<textarea id="motivo" name="motivo" rows="4" maxlength="1000"><?= e($v('motivo')) ?></textarea>
<small class="erro" id="erro-motivo"><?= e($erros['motivo'] ?? '') ?></small>
</div>
</fieldset>
<div class="campo<?= $campoErro('aceite') ?>">
<label class="check" for="aceite"><input type="checkbox" id="aceite" name="aceite" value="1" required aria-describedby="erro-aceite"<?= !empty($antigo['aceite']) ? ' checked' : '' ?>> Aceito receber contato da ONG sobre minha adoção.</label>
<small class="erro" id="erro-aceite"><?= e($erros['aceite'] ?? '') ?></small>
</div>
<button class="btn" type="submit">Enviar pré-cadastro</button>
</form>
</div></section></main>
<?php include __DIR__ . '/includes/rodape.php'; ?>
