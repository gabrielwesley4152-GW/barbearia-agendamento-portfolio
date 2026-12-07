<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
exigirLoginJson();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    jsonResponse(['erro' => 'ID inválido.'], 422);
}

$stmt = getConnection()->prepare('SELECT dia_semana, hora_inicio, hora_fim FROM horarios_trabalho WHERE barbeiro_id = ?');
$stmt->execute([$id]);

$mapa = [];
foreach ($stmt->fetchAll() as $row) {
    $mapa[(int) $row['dia_semana']] = [
        'inicio' => formatarHora($row['hora_inicio']),
        'fim' => formatarHora($row['hora_fim']),
    ];
}

jsonResponse(['horarios' => $mapa]);
