<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/** Configuração VAPID (config/push.php) ou null se ainda não foi gerada. */
function pushConfig(): ?array
{
    $arquivo = __DIR__ . '/../config/push.php';
    if (!is_file($arquivo) || !is_file(__DIR__ . '/../vendor/autoload.php')) {
        return null;
    }
    $cfg = require $arquivo;
    return (is_array($cfg) && !empty($cfg['public_key']) && !empty($cfg['private_key'])) ? $cfg : null;
}

/** Chave pública que o navegador precisa para assinar as notificações. */
function pushChavePublica(): string
{
    return pushConfig()['public_key'] ?? '';
}

/**
 * Envia uma notificação para todos os aparelhos do dono que ativaram o aplicativo.
 * Melhor esforço: nunca deve derrubar quem chamou (ex.: um cliente agendando).
 *
 * @param array{title: string, body: string, url?: string, tag?: string, id?: int} $payload
 */
function enviarPushParaAdmins(PDO $pdo, array $payload): int
{
    $cfg = pushConfig();
    if (!$cfg) {
        return 0;
    }

    $assinaturas = $pdo->query('SELECT endpoint_hash, endpoint, p256dh, auth FROM push_subscriptions')->fetchAll();
    if (!$assinaturas) {
        return 0;
    }

    require_once __DIR__ . '/../vendor/autoload.php';

    // No Windows/XAMPP o OpenSSL precisa saber onde está o openssl.cnf para criar chaves EC.
    if (!getenv('OPENSSL_CONF')) {
        foreach (['C:/xampp/apache/conf/openssl.cnf', 'C:/xampp/php/extras/openssl/openssl.cnf'] as $caminho) {
            if (is_file($caminho)) {
                putenv('OPENSSL_CONF=' . $caminho);
                break;
            }
        }
    }

    $email = getConfig('email', '');
    $esquema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $assunto = $email !== '' ? 'mailto:' . $email : $esquema . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');

    $webPush = new WebPush(
        ['VAPID' => ['subject' => $assunto, 'publicKey' => $cfg['public_key'], 'privateKey' => $cfg['private_key']]],
        ['TTL' => 6 * 3600, 'urgency' => 'high'],
        new \GuzzleHttp\Client(['timeout' => 8, 'connect_timeout' => 5])
    );

    $corpo = json_encode($payload, JSON_UNESCAPED_UNICODE);
    $porEndpoint = [];
    foreach ($assinaturas as $a) {
        $porEndpoint[$a['endpoint']] = $a['endpoint_hash'];
        $webPush->queueNotification(
            Subscription::create([
                'endpoint' => $a['endpoint'],
                'publicKey' => $a['p256dh'],
                'authToken' => $a['auth'],
                'contentEncoding' => 'aes128gcm',
            ]),
            $corpo
        );
    }

    $enviados = 0;
    $apagar = $pdo->prepare('DELETE FROM push_subscriptions WHERE endpoint_hash = ?');
    foreach ($webPush->flush() as $relatorio) {
        if ($relatorio->isSuccess()) {
            $enviados++;
        } elseif ($relatorio->isSubscriptionExpired()) {
            // Aparelho desinstalou o app ou revogou a permissão: remove para não tentar de novo.
            $hash = $porEndpoint[$relatorio->getEndpoint()] ?? null;
            if ($hash) {
                $apagar->execute([$hash]);
            }
        } else {
            error_log('[push] falha: ' . $relatorio->getReason());
        }
    }

    return $enviados;
}

/** Aviso de novo agendamento. */
function notificarNovoAgendamento(PDO $pdo, int $id, string $cliente, string $servico, string $data, string $hora): void
{
    enviarPushParaAdmins($pdo, [
        'title' => 'Novo agendamento',
        'body' => sprintf('%s · %s · %s às %s', $cliente, $servico, dataCurta($data), $hora),
        'tag' => 'agendamento-' . $id,
        'id' => $id,
        'url' => './#pedidos',
    ]);
}
