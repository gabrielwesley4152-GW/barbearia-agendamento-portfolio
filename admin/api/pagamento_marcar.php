<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
exigirLoginJson();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['erro' => 'Método não permitido.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

$agendamentoId = filter_var($input['agendamento_id'] ?? null, FILTER_VALIDATE_INT);
$status = (string) ($input['status'] ?? '');
$formaPagamento = (string) ($input['forma_pagamento'] ?? 'pix');
$valor = filter_var($input['valor'] ?? null, FILTER_VALIDATE_FLOAT);
$observacoes = trim((string) ($input['observacoes'] ?? ''));

$statusValidos = ['pendente', 'pago', 'estornado'];
$formasValidas = ['pix', 'dinheiro', 'cartao', 'outro'];

if (!$agendamentoId || !in_array($status, $statusValidos, true) || !in_array($formaPagamento, $formasValidas, true) || $valor === false || $valor < 0) {
    jsonResponse(['erro' => 'Dados de pagamento inválidos.'], 422);
}

$pdo = getConnection();

$stmt = $pdo->prepare('SELECT id FROM agendamentos WHERE id = ?');
$stmt->execute([$agendamentoId]);
if (!$stmt->fetch()) {
    jsonResponse(['erro' => 'Agendamento não encontrado.'], 404);
}

$pagoEm = $status === 'pago' ? date('Y-m-d H:i:s') : null;

$stmt = $pdo->prepare(
    'INSERT INTO pagamentos (agendamento_id, valor, forma_pagamento, status, observacoes, pago_em)
     VALUES (?, ?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE
        valor = VALUES(valor),
        forma_pagamento = VALUES(forma_pagamento),
        status = VALUES(status),
        observacoes = VALUES(observacoes),
        pago_em = VALUES(pago_em)'
);
$stmt->execute([$agendamentoId, $valor, $formaPagamento, $status, $observacoes !== '' ? $observacoes : null, $pagoEm]);

jsonResponse(['sucesso' => true, 'status' => $status]);
