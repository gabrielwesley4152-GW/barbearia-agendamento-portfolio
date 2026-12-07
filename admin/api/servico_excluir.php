<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
exigirLoginJson();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['erro' => 'Método não permitido.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);

if (!$id) {
    jsonResponse(['erro' => 'ID inválido.'], 422);
}

$pdo = getConnection();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM agendamentos WHERE servico_id = ?');
$stmt->execute([$id]);
if ((int) $stmt->fetchColumn() > 0) {
    // Existem agendamentos vinculados: apenas desativa em vez de excluir, preservando o histórico.
    $stmt = $pdo->prepare('UPDATE servicos SET ativo = 0 WHERE id = ?');
    $stmt->execute([$id]);
    jsonResponse(['sucesso' => true, 'desativado' => true]);
}

$stmt = $pdo->prepare('DELETE FROM servicos WHERE id = ?');
$stmt->execute([$id]);

jsonResponse(['sucesso' => true]);
