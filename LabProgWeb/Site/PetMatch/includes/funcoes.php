<?php
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

function e(?string $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valido(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

function flash(string $chave, $valor = null)
{
    if ($valor !== null) {
        $_SESSION['flash'][$chave] = $valor;
        return null;
    }
    $v = $_SESSION['flash'][$chave] ?? null;
    unset($_SESSION['flash'][$chave]);
    return $v;
}

function redirecionar(string $destino): never
{
    header('Location: ' . $destino);
    exit;
}

function so_digitos(string $v): string
{
    return preg_replace('/\D/', '', $v) ?? '';
}

function formatar_cpf(string $cpf): string
{
    return preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', $cpf);
}

function cpf_mascarado(string $cpf): string
{
    return '***.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-**';
}

function formatar_telefone(?string $t): string
{
    if (!$t) { return '—'; }
    return strlen($t) === 11
        ? preg_replace('/^(\d{2})(\d{5})(\d{4})$/', '($1) $2-$3', $t)
        : preg_replace('/^(\d{2})(\d{4})(\d{4})$/', '($1) $2-$3', $t);
}

function hora_curta(string $hms): string
{
    [$h, $m] = array_map('intval', explode(':', $hms));
    return $h . 'h' . ($m ? str_pad((string) $m, 2, '0', STR_PAD_LEFT) : '');
}

function emoji_pet(string $especie): string
{
    return $especie === 'gato' ? '🐱' : '🐶';
}

function descricao_pet(array $p): string
{
    $especie = $p['especie'] === 'cao' ? 'Cão' : ($p['sexo'] === 'F' ? 'Gata' : 'Gato');
    $anos = (int) $p['idade_anos'];
    $porte = ['pequeno' => 'pequeno', 'medio' => 'médio', 'grande' => 'grande'][$p['porte']];
    return $especie . ' • ' . $anos . ($anos === 1 ? ' ano' : ' anos') . ' • Porte ' . $porte;
}

function validar_nome(string $v): string
{
    $v = trim($v);
    if ($v === '') { return 'Informe seu nome completo.'; }
    if (mb_strlen($v) > 120) { return 'Nome muito longo (máximo 120 caracteres).'; }
    if (count(preg_split('/\s+/', $v)) < 2 || !preg_match("/^\p{L}[\p{L}'’\- ]+$/u", $v)) {
        return 'Digite nome e sobrenome, usando apenas letras.';
    }
    return '';
}

function validar_email(string $v): string
{
    $v = trim($v);
    if ($v === '') { return 'Informe seu e-mail.'; }
    if (mb_strlen($v) > 120 || !filter_var($v, FILTER_VALIDATE_EMAIL)) {
        return 'E-mail inválido. Use o formato nome@exemplo.com.';
    }
    return '';
}

function cpf_valido(string $d): bool
{
    if (strlen($d) !== 11 || preg_match('/^(\d)\1{10}$/', $d)) { return false; }
    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($i = 0; $i < $t; $i++) { $soma += (int) $d[$i] * ($t + 1 - $i); }
        if ((($soma * 10) % 11) % 10 !== (int) $d[$t]) { return false; }
    }
    return true;
}

function validar_cpf(string $v): string
{
    $d = so_digitos($v);
    if ($d === '') { return 'Informe seu CPF.'; }
    if (strlen($d) < 11) { return 'O CPF tem 11 dígitos.'; }
    if (!cpf_valido($d)) { return 'CPF inválido. Confira os números.'; }
    return '';
}

function validar_nascimento(string $v): string
{
    if ($v === '') { return 'Informe sua data de nascimento.'; }
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    if (!$d || $d->format('Y-m-d') !== $v) { return 'Data de nascimento inválida.'; }
    $idade = $d->diff(new DateTime('today'))->y;
    if ($d > new DateTime('today') || $idade > 120) { return 'Data de nascimento inválida.'; }
    if ($idade < IDADE_MINIMA) { return 'É preciso ter ' . IDADE_MINIMA . ' anos ou mais para adotar.'; }
    return '';
}

function validar_telefone(string $v): string
{
    $d = so_digitos($v);
    if ($d === '') { return ''; }
    if (strlen($d) < 10 || strlen($d) > 11) { return 'Telefone incompleto. Digite o DDD e o número.'; }
    if ((int) substr($d, 0, 2) < 11) { return 'DDD inválido.'; }
    if (strlen($d) === 11 && $d[2] !== '9') { return 'Celular deve começar com 9 depois do DDD.'; }
    return '';
}

function validar_cidade(string $v): string
{
    $v = trim($v);
    if ($v === '') { return 'Informe sua cidade.'; }
    if (mb_strlen($v) > 80 || !preg_match("/^\p{L}[\p{L}'’.\- ]+$/u", $v)) {
        return 'Cidade inválida. Use apenas letras.';
    }
    return '';
}
