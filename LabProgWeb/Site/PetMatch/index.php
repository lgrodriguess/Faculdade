<?php
require_once __DIR__ . '/includes/funcoes.php';

$pdo = db();

$pets = $pdo->query("SELECT * FROM pet WHERE status = 'disponivel' ORDER BY id_pet")->fetchAll();

$tracos = [];
$q = $pdo->query('SELECT pt.id_pet, t.descricao
                    FROM pet_traco pt JOIN traco t ON t.id_traco = pt.id_traco
                   ORDER BY pt.id_pet, t.id_traco');
foreach ($q as $linha) { $tracos[$linha['id_pet']][] = $linha['descricao']; }

$jsPets = [];
$jsFotos = [];
foreach ($pets as $p) {
    $artigo = $p['sexo'] === 'F' ? 'a' : 'o';
    $jsPets[$p['slug']] = [
        'nome'      => $p['nome'],
        'artigo'    => $artigo,
        'emoji'     => emoji_pet($p['especie']),
        'info'      => descricao_pet($p),
        'historia'  => $p['historia'],
        'tracos'    => $tracos[$p['id_pet']] ?? [],
    ];
    if ($p['foto']) {
        $jsFotos[$p['slug']] = array_filter([
            'src' => $p['foto'],
            'alt' => $p['foto_alt'],
            'pos' => $p['foto_pos'],
        ]);
    }
}
$flags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$scriptsAntes = '<script>window.PETS = ' . json_encode($jsPets, $flags)
              . '; window.PET_FOTOS = ' . json_encode($jsFotos, $flags) . ';</script>';

$feiras  = $pdo->query('SELECT * FROM feira_adocao ORDER BY id_feira')->fetchAll();
$vacinas = $pdo->query('SELECT * FROM vacina ORDER BY id_vacina')->fetchAll();

$titulo = 'PetMatch – Adote um amigo';
$pagina = 'inicio';
$scripts = ['assets/js/fotos.js', 'assets/js/script.js'];
include __DIR__ . '/includes/cabecalho.php';
?>
<main>
<div class="banner"><div class="wrap">
<h1>Seu novo melhor amigo está esperando por você</h1>
<p>Conectamos animais resgatados a famílias que querem dar um lar. Conheça quem está pronto para adoção.</p>
<a class="btn" href="cadastro.php">Quero adotar</a>
</div></div>

<section id="pets"><div class="wrap">
<h2>Pets para adoção</h2>

<form class="filtros" id="filtros" role="search" aria-label="Filtrar pets" hidden>
<label for="f-nome">Buscar por nome<input type="search" id="f-nome" placeholder="Ex.: Thor" autocomplete="off"></label>
<label for="f-especie">Espécie
<select id="f-especie"><option value="">Todas</option><option value="cao">Cães</option><option value="gato">Gatos</option></select></label>
<label for="f-porte">Porte
<select id="f-porte"><option value="">Todos</option><option value="pequeno">Pequeno</option><option value="medio">Médio</option><option value="grande">Grande</option></select></label>
<button class="btn btn-ghost" type="reset">Limpar filtros</button>
</form>
<p class="status" id="f-status" role="status" aria-live="polite"></p>

<div class="cards" id="lista-pets">
<?php foreach ($pets as $p): $artigo = $p['sexo'] === 'F' ? 'a' : 'o'; ?>
<article class="card" data-id="<?= e($p['slug']) ?>" data-especie="<?= e($p['especie']) ?>" data-porte="<?= e($p['porte']) ?>">
    <div class="pic" aria-hidden="true"><?= emoji_pet($p['especie']) ?></div>
    <div class="body">
      <h3><?= e($p['nome']) ?></h3>
      <span class="tag"><?= e(descricao_pet($p)) ?></span>
      <p><?= e($p['resumo']) ?></p>
      <div class="actions">
        <button class="btn btn-ghost" type="button">Ver história</button>
        <a class="btn" href="cadastro.php?pet=<?= e(urlencode($p['slug'])) ?>">Adotar <?= $artigo ?> <?= e($p['nome']) ?></a>
      </div>
    </div>
  </article>
<?php endforeach; ?>
</div>
<p class="vazio" id="sem-resultado" style="display:<?= $pets ? 'none' : 'block' ?>"><?= $pets ? 'Nenhum pet encontrado com esses filtros. Tente limpar a busca.' : 'No momento não há pets disponíveis. Volte em breve!' ?></p>
</div></section>

<section class="alt" id="feiras"><div class="wrap"><div class="tables">
<div><table>
<caption>Feiras de adoção</caption>
<thead><tr><th>Dia</th><th>Horário</th><th>Local</th></tr></thead>
<tbody>
<?php foreach ($feiras as $f): ?>
<tr><td><?= e($f['dia_semana']) ?></td><td><?= e(hora_curta($f['hora_inicio'])) ?> às <?= e(hora_curta($f['hora_fim'])) ?></td><td><?= e($f['local']) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<div><table>
<caption>Custo das vacinas</caption>
<thead><tr><th>Vacina</th><th>Para</th><th>Valor</th></tr></thead>
<tbody>
<?php foreach ($vacinas as $v): ?>
<tr><td><?= e($v['nome']) ?></td><td><?= e($v['indicada_para']) ?></td><td>R$ <?= number_format((float) $v['valor'], 2, ',', '.') ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
</div></div></section>

<section id="galeria"><div class="wrap">
<h2>Momentos na ONG</h2>
<div class="carousel" id="carrossel" role="region" aria-roledescription="carrossel" aria-label="Galeria de fotos">
<div class="stage">
<div class="slides" aria-live="off">
<figure class="slide" style="--bg:#fff1c2"><div class="foto" aria-hidden="true">🐶</div><figcaption>Thor na hora da bolinha, no pátio da ONG</figcaption></figure>
<figure class="slide" style="--bg:#d9efe9"><div class="foto" aria-hidden="true">🐱</div><figcaption>Mel tirando a soneca da tarde</figcaption></figure>
<figure class="slide" style="--bg:#ffe0d6"><div class="foto" aria-hidden="true">🐕</div><figcaption>Bidu no passeio de fim de tarde</figcaption></figure>
<figure class="slide" style="--bg:#e3eafc"><div class="foto" aria-hidden="true">🐈</div><figcaption>Luna inspecionando a prateleira mais alta</figcaption></figure>
<figure class="slide" style="--bg:#eef6f4"><div class="foto" aria-hidden="true">🐾</div><figcaption>Voluntários e pets em mais uma feira de adoção</figcaption></figure>
</div>
<button class="car-btn prev" type="button" aria-label="Foto anterior">‹</button>
<button class="car-btn next" type="button" aria-label="Próxima foto">›</button>
</div>
<div class="car-bar">
<button class="btn btn-ghost car-pause" type="button" aria-label="Pausar a troca automática">Pausar</button>
<div class="dots"></div>
</div>
</div>
</div></section>
</main>

<div class="modal" id="modal-pet" style="display:none">
<div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="modal-titulo" tabindex="-1">
<button class="modal-close" type="button" aria-label="Fechar">×</button>
<div class="modal-pic" id="modal-emoji" aria-hidden="true"></div>
<div class="modal-content">
<h2 id="modal-titulo"></h2>
<span class="tag" id="modal-info"></span>
<p id="modal-historia"></p>
<ul class="chips" id="modal-tracos"></ul>
<a class="btn" id="modal-adotar" href="cadastro.php">Quero adotar</a>
</div>
</div>
</div>

<?php include __DIR__ . '/includes/rodape.php'; ?>
