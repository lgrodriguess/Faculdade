<?php
require_once __DIR__ . '/includes/funcoes.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirecionar('cadastro.php'); }

if (!csrf_valido()) {
    flash('erros', ['geral' => 'Sessão expirada. Preencha o formulário novamente.']);
    redirecionar('cadastro.php');
}

$nome       = preg_replace('/\s+/u', ' ', trim((string) ($_POST['nome'] ?? '')));
$email      = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
$cpf        = so_digitos((string) ($_POST['cpf'] ?? ''));
$nascimento = trim((string) ($_POST['nascimento'] ?? ''));
$telefone   = so_digitos((string) ($_POST['telefone'] ?? ''));
$cidade     = preg_replace('/\s+/u', ' ', trim((string) ($_POST['cidade'] ?? '')));
$slugPet    = trim((string) ($_POST['pet'] ?? ''));
$idMoradia  = (int) ($_POST['moradia'] ?? 0);
$jaTevePets = ($_POST['pets'] ?? '') === 'nao' ? 0 : 1;
$motivo     = trim((string) ($_POST['motivo'] ?? ''));
$aceite     = !empty($_POST['aceite']);

$antigo = [
    'nome' => $nome, 'email' => $email, 'cpf' => $cpf !== '' ? formatar_cpf($cpf) : '',
    'nascimento' => $nascimento, 'telefone' => $telefone, 'cidade' => $cidade,
    'pet' => $slugPet, 'moradia' => (string) $idMoradia, 'pets' => $jaTevePets ? 'sim' : 'nao',
    'motivo' => $motivo, 'aceite' => $aceite,
];

$erros = array_filter([
    'nome'       => validar_nome($nome),
    'email'      => validar_email($email),
    'cpf'        => validar_cpf($cpf),
    'nascimento' => validar_nascimento($nascimento),
    'telefone'   => validar_telefone($telefone),
    'cidade'     => validar_cidade($cidade),
    'motivo'     => mb_strlen($motivo) > 1000 ? 'O motivo pode ter no máximo 1000 caracteres.' : '',
    'aceite'     => $aceite ? '' : 'Você precisa aceitar para continuar.',
]);

$pdo = db();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM tipo_moradia WHERE id_moradia = ?');
$stmt->execute([$idMoradia]);
if (!$stmt->fetchColumn()) { $erros['moradia'] = 'Escolha um tipo de moradia válido.'; }

$idPet = null;
if ($slugPet !== '') {
    $stmt = $pdo->prepare("SELECT id_pet FROM pet WHERE slug = ? AND status = 'disponivel'");
    $stmt->execute([$slugPet]);
    $idPet = $stmt->fetchColumn();
    if ($idPet === false) { $erros['pet'] = 'Este pet não está mais disponível para adoção.'; }
}

if ($erros) {
    flash('erros', $erros);
    flash('antigo', $antigo);
    redirecionar('cadastro.php');
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT id_adotante FROM adotante WHERE cpf = ?');
    $stmt->execute([$cpf]);
    $idAdotante = $stmt->fetchColumn();

    $dados = [$nome, $email, $nascimento, $telefone !== '' ? $telefone : null, $cidade, $idMoradia, $jaTevePets, 1];

    if ($idAdotante) {
        $stmt = $pdo->prepare('UPDATE adotante
                                  SET nome = ?, email = ?, data_nascimento = ?, telefone = ?, cidade = ?,
                                      id_moradia = ?, ja_teve_pets = ?, aceita_contato = ?
                                WHERE id_adotante = ?');
        $stmt->execute([...$dados, $idAdotante]);
    } else {
        $stmt = $pdo->prepare('INSERT INTO adotante
                (nome, email, data_nascimento, telefone, cidade, id_moradia, ja_teve_pets, aceita_contato, cpf)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([...$dados, $cpf]);
        $idAdotante = (int) $pdo->lastInsertId();
    }

    $stmt = $pdo->prepare('INSERT INTO solicitacao_adocao (id_adotante, id_pet, motivo) VALUES (?, ?, ?)');
    $stmt->execute([$idAdotante, $idPet ?: null, $motivo !== '' ? $motivo : null]);

    $pdo->commit();
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }

    if ($ex->getCode() === '23000') {
        $msg = $ex->getMessage();
        if (stripos($msg, 'uq_adotante_email') !== false) {
            $erro = ['email' => 'Este e-mail já está cadastrado para outro CPF.'];
        } elseif (stripos($msg, 'uq_sol_adotante_pet') !== false) {
            $erro = ['pet' => 'Você já enviou um pré-cadastro para este pet.'];
        } else {
            $erro = ['geral' => 'Já existe um cadastro com estes dados.'];
        }
    } else {
        error_log('PetMatch: erro ao gravar – ' . $ex->getMessage());
        $erro = ['geral' => 'Erro ao salvar. Tente novamente em instantes.'];
    }
    flash('erros', $erro);
    flash('antigo', $antigo);
    redirecionar('cadastro.php');
}

$primeiroNome = explode(' ', $nome)[0];
$petNome = '';
if ($idPet) {
    $stmt = $pdo->prepare('SELECT nome FROM pet WHERE id_pet = ?');
    $stmt->execute([$idPet]);
    $petNome = ' Pet de interesse: ' . $stmt->fetchColumn() . '.';
}
flash('ok', 'Pré-cadastro recebido, ' . $primeiroNome . '!' . $petNome
          . ' A ONG vai entrar em contato pelo e-mail informado.');
redirecionar('cadastro.php');
