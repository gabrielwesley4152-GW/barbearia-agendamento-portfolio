<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
iniciarSessao();

$barbeiroId = filter_input(INPUT_GET, 'barbeiro_id', FILTER_VALIDATE_INT);
$servicoId = filter_input(INPUT_GET, 'servico_id', FILTER_VALIDATE_INT);
$data = $_GET['data'] ?? '';

if (!$barbeiroId || !$servicoId || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
    jsonResponse(['erro' => 'Parâmetros inválidos.'], 400);
}

$hoje = new DateTime('today');
$dataObj = DateTime::createFromFormat('Y-m-d', $data);
if (!$dataObj || $dataObj < $hoje) {
    jsonResponse(['erro' => 'Data inválida.'], 400);
}

$diasFuturos = (int) getConfig('dias_agenda_futura', '30');
$limite = (clone $hoje)->modify("+{$diasFuturos} days");
if ($dataObj > $limite) {
    jsonResponse(['erro' => 'Data fora do período de agendamento.'], 400);
}

$pdo = getConnection();

$stmt = $pdo->prepare('SELECT duracao_min FROM servicos WHERE id = ? AND ativo = 1');
$stmt->execute([$servicoId]);
$servico = $stmt->fetch();

$stmt = $pdo->prepare('SELECT id FROM barbeiros WHERE id = ? AND ativo = 1');
$stmt->execute([$barbeiroId]);
$barbeiro = $stmt->fetch();

if (!$servico || !$barbeiro) {
    jsonResponse(['erro' => 'Serviço ou barbeiro não encontrado.'], 404);
}

$slots = calcularHorariosDisponiveis($pdo, $barbeiroId, $data, (int) $servico['duracao_min']);

jsonResponse([
    'data' => $data,
    'dia_semana' => nomeDiaSemana((int) $dataObj->format('w')),
    'slots' => $slots,
]);
