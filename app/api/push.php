<?php
declare(strict_types=1);

require_once __DIR__ . '/_boot.php';
require_once __DIR__ . '/../../includes/push.php';
exigirLoginJson();

$pdo = getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    jsonResponse(['chave' => pushChavePublica()]);
}

apenasMetodo('POST');
$in = lerJson();
$acao = (string) ($in['acao'] ?? '');

if ($acao === 'assinar') {
    $sub = $in['subscription'] ?? [];
    $endpoint = (string) ($sub['endpoint'] ?? '');
    $p256dh = (string) ($sub['keys']['p256dh'] ?? '');
    $auth = (string) ($sub['keys']['auth'] ?? '');

    if (!preg_match('#^https://#', $endpoint) || strlen($endpoint) > 2000 || $p256dh === '' || $auth === ''
        || strlen($p256dh) > 255 || strlen($auth) > 255) {
        jsonResponse(['erro' => 'Assinatura inválida.'], 422);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO push_subscriptions (admin_id, endpoint_hash, endpoint, p256dh, auth, user_agent)
         VALUES (?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE admin_id = VALUES(admin_id), p256dh = VALUES(p256dh), auth = VALUES(auth), user_agent = VALUES(user_agent)'
    );
    $stmt->execute([
        (int) $_SESSION['admin_id'],
        hash('sha256', $endpoint),
        $endpoint,
        $p256dh,
        $auth,
        mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250),
    ]);
    jsonResponse(['sucesso' => true]);
}

if ($acao === 'cancelar') {
    $endpoint = (string) ($in['endpoint'] ?? '');
    $stmt = $pdo->prepare('DELETE FROM push_subscriptions WHERE endpoint_hash = ?');
    $stmt->execute([hash('sha256', $endpoint)]);
    jsonResponse(['sucesso' => true]);
}

if ($acao === 'teste') {
    $enviados = enviarPushParaAdmins($pdo, [
        'title' => 'Notificação funcionando',
        'body' => 'É assim que você vai ser avisado de cada novo agendamento.',
        'tag' => 'teste',
        'url' => './',
    ]);
    jsonResponse(['sucesso' => true, 'enviados' => $enviados]);
}

jsonResponse(['erro' => 'Ação desconhecida.'], 422);
