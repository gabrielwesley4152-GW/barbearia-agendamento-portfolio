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
$especialidade = trim((string) ($input['especialidade'] ?? ''));
$instagram = trim((string) ($input['instagram'] ?? ''));
$cor = trim((string) ($input['cor'] ?? '#c9a04d'));
$ativo = !empty($input['ativo']) ? 1 : 0;
$horarios = is_array($input['horarios'] ?? null) ? $input['horarios'] : [];

if (mb_strlen($nome) < 2) {
    jsonResponse(['erro' => 'Informe o nome do barbeiro.'], 422);
}

if (!preg_match('/^#[0-9a-fA-F]{6}$/', $cor)) {
    $cor = '#c9a04d';
}

$pdo = getConnection();

try {
    $pdo->beginTransaction();

    if ($id) {
        $stmt = $pdo->prepare('UPDATE barbeiros SET nome=?, especialidade=?, instagram=?, cor=?, ativo=? WHERE id=?');
        $stmt->execute([$nome, $especialidade ?: null, $instagram ?: null, $cor, $ativo, $id]);
    } else {
        $ordem = (int) $pdo->query('SELECT COALESCE(MAX(ordem), 0) + 1 FROM barbeiros')->fetchColumn();
        $stmt = $pdo->prepare('INSERT INTO barbeiros (nome, especialidade, instagram, cor, ativo, ordem) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$nome, $especialidade ?: null, $instagram ?: null, $cor, $ativo, $ordem]);
        $id = (int) $pdo->lastInsertId();
    }

    $stmt = $pdo->prepare('DELETE FROM horarios_trabalho WHERE barbeiro_id = ?');
    $stmt->execute([$id]);

    $insert = $pdo->prepare('INSERT INTO horarios_trabalho (barbeiro_id, dia_semana, hora_inicio, hora_fim) VALUES (?,?,?,?)');

    foreach ($horarios as $h) {
        if (empty($h['ativo'])) {
            continue;
        }
        $dia = filter_var($h['dia_semana'] ?? null, FILTER_VALIDATE_INT);
        $inicio = (string) ($h['inicio'] ?? '');
        $fim = (string) ($h['fim'] ?? '');

        if ($dia === false || $dia < 0 || $dia > 6) {
            continue;
        }
        if (!preg_match('/^\d{2}:\d{2}$/', $inicio) || !preg_match('/^\d{2}:\d{2}$/', $fim)) {
            continue;
        }
        if ($inicio >= $fim) {
            continue;
        }
        $insert->execute([$id, $dia, $inicio, $fim]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    jsonResponse(['erro' => 'Não foi possível salvar o barbeiro.'], 500);
}

jsonResponse(['sucesso' => true, 'id' => $id]);
