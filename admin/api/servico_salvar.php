<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
exigirLoginJson();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['erro' => 'Método não permitido.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

$id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
$nome = trim((string) ($input['nome'] ?? ''));
$descricao = trim((string) ($input['descricao'] ?? ''));
$duracao = filter_var($input['duracao_min'] ?? null, FILTER_VALIDATE_INT);
$preco = filter_var($input['preco'] ?? null, FILTER_VALIDATE_FLOAT);
$icone = trim((string) ($input['icone'] ?? 'fa-scissors'));
$ativo = !empty($input['ativo']) ? 1 : 0;

if (mb_strlen($nome) < 2 || !$duracao || $duracao < 5 || $preco === false || $preco < 0) {
    jsonResponse(['erro' => 'Preencha nome, duração (min. 5) e preço corretamente.'], 422);
}

if (!preg_match('/^fa-[a-z0-9-]+$/', $icone)) {
    $icone = 'fa-scissors';
}

$pdo = getConnection();

if ($id) {
    $stmt = $pdo->prepare('UPDATE servicos SET nome=?, descricao=?, duracao_min=?, preco=?, icone=?, ativo=? WHERE id=?');
    $stmt->execute([$nome, $descricao ?: null, $duracao, $preco, $icone, $ativo, $id]);
} else {
    $ordem = (int) $pdo->query('SELECT COALESCE(MAX(ordem), 0) + 1 FROM servicos')->fetchColumn();
    $stmt = $pdo->prepare('INSERT INTO servicos (nome, descricao, duracao_min, preco, icone, ativo, ordem) VALUES (?,?,?,?,?,?,?)');
    $stmt->execute([$nome, $descricao ?: null, $duracao, $preco, $icone, $ativo, $ordem]);
    $id = (int) $pdo->lastInsertId();
}

jsonResponse(['sucesso' => true, 'id' => $id]);
