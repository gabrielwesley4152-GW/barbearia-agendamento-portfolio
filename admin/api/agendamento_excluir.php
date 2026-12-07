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

$stmt = getConnection()->prepare('DELETE FROM agendamentos WHERE id = ?');
$stmt->execute([$id]);

jsonResponse(['sucesso' => true]);
