<?php
declare(strict_types=1);

require_once __DIR__ . '/_boot.php';
exigirLoginJson();
apenasMetodo('GET');

$hoje = date('Y-m-d');
$de = (string) ($_GET['de'] ?? $hoje);
$ate = (string) ($_GET['ate'] ?? date('Y-m-d', strtotime('+60 days')));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $de) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ate)) {
    jsonResponse(['erro' => 'Período inválido.'], 422);
}

$pdo = getConnection();

$stmt = $pdo->prepare(
    "SELECT a.id, a.data, a.hora_inicio, a.hora_fim, a.cliente_nome, a.cliente_telefone, a.observacoes, a.status, a.criado_em,
            s.nome AS servico, s.duracao_min, s.preco, b.nome AS barbeiro,
            p.status AS pag_status, p.valor AS pag_valor, p.forma_pagamento AS pag_forma
     FROM agendamentos a
     JOIN servicos s ON s.id = a.servico_id
     JOIN barbeiros b ON b.id = a.barbeiro_id
     LEFT JOIN pagamentos p ON p.agendamento_id = a.id
     WHERE a.data BETWEEN ? AND ?
     ORDER BY a.data ASC, a.hora_inicio ASC"
);
$stmt->execute([$de, $ate]);

$itens = [];
foreach ($stmt->fetchAll() as $r) {
    $itens[] = [
        'id' => (int) $r['id'],
        'data' => $r['data'],
        'inicio' => substr($r['hora_inicio'], 0, 5),
        'fim' => substr($r['hora_fim'], 0, 5),
        'cliente' => $r['cliente_nome'],
        'telefone' => $r['cliente_telefone'],
        'servico' => $r['servico'],
        'duracao' => (int) $r['duracao_min'],
        'preco' => (float) $r['preco'],
        'barbeiro' => $r['barbeiro'],
        'status' => $r['status'],
        'obs' => $r['observacoes'] ?? '',
        'criado_em' => $r['criado_em'],
        'pag_status' => $r['pag_status'] ?? 'pendente',
        'pag_valor' => (float) ($r['pag_valor'] ?? $r['preco']),
        'pag_forma' => $r['pag_forma'] ?? 'pix',
    ];
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM agendamentos WHERE status = 'pendente' AND data >= ?");
$stmt->execute([$hoje]);
$pendentes = (int) $stmt->fetchColumn();

jsonResponse([
    'ok' => true,
    'hoje' => $hoje,
    'agora' => date('H:i'),
    'pendentes' => $pendentes,
    'ultimo_id' => (int) $pdo->query('SELECT COALESCE(MAX(id), 0) FROM agendamentos')->fetchColumn(),
    'itens' => $itens,
]);
