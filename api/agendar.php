<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
iniciarSessao();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['erro' => 'Método não permitido.'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

if (!csrfValido($input['csrf_token'] ?? null)) {
    jsonResponse(['erro' => 'Sessão expirada. Atualize a página e tente novamente.'], 419);
}

$nome = trim((string) ($input['cliente_nome'] ?? ''));
$telefone = trim((string) ($input['cliente_telefone'] ?? ''));
$email = trim((string) ($input['cliente_email'] ?? ''));
$observacoes = trim((string) ($input['observacoes'] ?? ''));
$servicoId = filter_var($input['servico_id'] ?? null, FILTER_VALIDATE_INT);
$barbeiroId = filter_var($input['barbeiro_id'] ?? null, FILTER_VALIDATE_INT);
$data = (string) ($input['data'] ?? '');
$hora = (string) ($input['hora'] ?? '');

$erros = [];

if (mb_strlen($nome) < 3) {
    $erros[] = 'Informe seu nome completo.';
}

$telefoneDigits = preg_replace('/\D/', '', $telefone);
if (strlen($telefoneDigits) < 10) {
    $erros[] = 'Informe um telefone/WhatsApp válido com DDD.';
}

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $erros[] = 'Informe um e-mail válido ou deixe o campo em branco.';
}

if (!$servicoId || !$barbeiroId) {
    $erros[] = 'Selecione o serviço e o barbeiro.';
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data) || !preg_match('/^\d{2}:\d{2}$/', $hora)) {
    $erros[] = 'Selecione uma data e horário válidos.';
}

if (mb_strlen($observacoes) > 255) {
    $erros[] = 'As observações devem ter no máximo 255 caracteres.';
}

if (!empty($erros)) {
    jsonResponse(['erro' => implode(' ', $erros)], 422);
}

$pdo = getConnection();

$stmt = $pdo->prepare('SELECT * FROM servicos WHERE id = ? AND ativo = 1');
$stmt->execute([$servicoId]);
$servico = $stmt->fetch();

$stmt = $pdo->prepare('SELECT * FROM barbeiros WHERE id = ? AND ativo = 1');
$stmt->execute([$barbeiroId]);
$barbeiro = $stmt->fetch();

if (!$servico || !$barbeiro) {
    jsonResponse(['erro' => 'Serviço ou barbeiro inválido.'], 404);
}

$dataObj = DateTime::createFromFormat('Y-m-d', $data);
$hoje = new DateTime('today');
$diasFuturos = (int) getConfig('dias_agenda_futura', '30');
$limite = (clone $hoje)->modify("+{$diasFuturos} days");

if (!$dataObj || $dataObj < $hoje || $dataObj > $limite) {
    jsonResponse(['erro' => 'Data fora do período de agendamento permitido.'], 422);
}

$duracao = (int) $servico['duracao_min'];
$horaInicioObj = DateTime::createFromFormat('Y-m-d H:i', $data . ' ' . $hora);
if (!$horaInicioObj) {
    jsonResponse(['erro' => 'Horário inválido.'], 422);
}
$horaFimObj = (clone $horaInicioObj)->modify("+{$duracao} minutes");

$statusInicial = !empty($_SESSION['admin_id']) ? 'confirmado' : 'pendente';

try {
    $pdo->beginTransaction();

    // Trava as linhas do barbeiro nesse dia para evitar duplo agendamento concorrente
    $stmt = $pdo->prepare(
        "SELECT hora_inicio, hora_fim FROM agendamentos
         WHERE barbeiro_id = ? AND data = ? AND status != 'cancelado' FOR UPDATE"
    );
    $stmt->execute([$barbeiroId, $data]);
    $ocupados = $stmt->fetchAll();

    foreach ($ocupados as $o) {
        $oInicio = DateTime::createFromFormat('Y-m-d H:i:s', $data . ' ' . $o['hora_inicio']);
        $oFim = DateTime::createFromFormat('Y-m-d H:i:s', $data . ' ' . $o['hora_fim']);
        if ($horaInicioObj < $oFim && $horaFimObj > $oInicio) {
            $pdo->rollBack();
            jsonResponse(['erro' => 'Esse horário acabou de ser reservado por outro cliente. Escolha outro horário.'], 409);
        }
    }

    // Revalida se o horário está dentro do expediente do barbeiro
    $diaSemana = (int) $dataObj->format('w');
    $stmt = $pdo->prepare('SELECT hora_inicio, hora_fim FROM horarios_trabalho WHERE barbeiro_id = ? AND dia_semana = ?');
    $stmt->execute([$barbeiroId, $diaSemana]);
    $expediente = $stmt->fetch();

    if (!$expediente) {
        $pdo->rollBack();
        jsonResponse(['erro' => 'O barbeiro não atende neste dia.'], 422);
    }

    $expInicio = DateTime::createFromFormat('Y-m-d H:i:s', $data . ' ' . $expediente['hora_inicio']);
    $expFim = DateTime::createFromFormat('Y-m-d H:i:s', $data . ' ' . $expediente['hora_fim']);

    if ($horaInicioObj < $expInicio || $horaFimObj > $expFim) {
        $pdo->rollBack();
        jsonResponse(['erro' => 'Horário fora do expediente do barbeiro.'], 422);
    }

    $antecedenciaMin = (int) getConfig('antecedencia_minima_min', '30');
    $limiteMinimo = (new DateTime())->modify("+{$antecedenciaMin} minutes");
    if ($horaInicioObj < $limiteMinimo) {
        $pdo->rollBack();
        jsonResponse(['erro' => 'Escolha um horário com mais antecedência.'], 422);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO agendamentos (cliente_nome, cliente_telefone, cliente_email, servico_id, barbeiro_id, data, hora_inicio, hora_fim, observacoes, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $nome,
        $telefoneDigits,
        $email !== '' ? $email : null,
        $servicoId,
        $barbeiroId,
        $data,
        $horaInicioObj->format('H:i:s'),
        $horaFimObj->format('H:i:s'),
        $observacoes !== '' ? $observacoes : null,
        $statusInicial,
    ]);

    $id = (int) $pdo->lastInsertId();

    $stmt = $pdo->prepare(
        'INSERT INTO pagamentos (agendamento_id, valor, forma_pagamento, status) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$id, $servico['preco'], 'pix', 'pendente']);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['erro' => 'Não foi possível concluir o agendamento. Tente novamente.'], 500);
}

$resposta = [
    'sucesso' => true,
    'agendamento' => [
        'id' => $id,
        'servico' => $servico['nome'],
        'preco' => (float) $servico['preco'],
        'barbeiro' => $barbeiro['nome'],
        'data' => $data,
        'data_formatada' => formatarDataBR($data),
        'hora' => $horaInicioObj->format('H:i'),
        'status' => $statusInicial,
    ],
];

// Reserva feita por um cliente: responde na hora e avisa o dono no aplicativo em seguida.
// (Reservas criadas pelo próprio dono, já confirmadas, não geram aviso.)
if ($statusInicial === 'pendente') {
    responderEDepois($resposta, function () use ($pdo, $id, $nome, $servico, $data, $horaInicioObj) {
        require_once __DIR__ . '/../includes/push.php';
        notificarNovoAgendamento($pdo, $id, $nome, $servico['nome'], $data, $horaInicioObj->format('H:i'));
    });
}

jsonResponse($resposta);
