<?php
$pagina = $pagina ?? '';
$atual = fn(string $p) => $pagina === $p ? ' aria-current="page"' : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo ?? 'PetMatch') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600&family=Nunito:wght@400;700&display=swap">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header><div class="wrap">
<a class="logo" href="index.php">PetMatch</a>
<nav aria-label="Principal">
<a href="index.php"<?= $atual('inicio') ?>>Início</a>
<a href="sobre.php"<?= $atual('sobre') ?>>Sobre nós</a>
<a href="cadastro.php"<?= $atual('adotar') ?>>Quero adotar</a>
</nav></div></header>
