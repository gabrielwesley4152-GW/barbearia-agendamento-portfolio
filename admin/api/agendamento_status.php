<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
exigirLoginJson();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['erro' => 'Método não permitido.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

$id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
$status = (string) ($input['status'] ?? '');

$statusValidos = ['pendente', 'confirmado', 'concluido', 'cancelado'];

if (!$id || !in_array($status, $statusValidos, true)) {
    jsonResponse(['erro' => 'Dados inválidos.'], 422);
}

$pdo = getConnection();
$stmt = $pdo->prepare('UPDATE agendamentos SET status = ? WHERE id = ?');
$stmt->execute([$status, $id]);

jsonResponse(['sucesso' => true, 'status' => $status]);
