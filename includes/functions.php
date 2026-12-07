<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

// A barbearia fica em Alagoas: horários livres e "aberto agora" dependem desse relógio.
date_default_timezone_set('America/Sao_Paulo');

/**
 * Inicia a sessão com cookie de 30 dias (o aplicativo instalado precisa continuar
 * logado), HttpOnly e SameSite=Lax (barra POSTs vindos de outros sites).
 */
function iniciarSessao(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $vida = 60 * 60 * 24 * 30;
    ini_set('session.gc_maxlifetime', (string) $vida);
    session_set_cookie_params([
        'lifetime' => $vida,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** Ícone do sprite (includes/icons.php). */
function icon(string $nome, string $classe = ''): string
{
    return '<svg class="ic ' . e($classe) . '" aria-hidden="true" focusable="false"><use href="#i-' . e($nome) . '"/></svg>';
}

/**
 * Lê um valor da tabela de configurações, com valor padrão de fallback.
 */
function getConfig(string $chave, string $padrao = ''): string
{
    static $cache = null;

    if ($cache === null) {
        $cache = [];
        $stmt = getConnection()->query('SELECT chave, valor FROM configuracoes');
        foreach ($stmt->fetchAll() as $row) {
            $cache[$row['chave']] = $row['valor'];
        }
    }

    return $cache[$chave] ?? $padrao;
}

/**
 * Horário de funcionamento por dia da semana (0=domingo), unindo os barbeiros ativos.
 * @return array<int, array{ini: string, fim: string}|null>
 */
function getHorariosSemana(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $cache = array_fill(0, 7, null);
    $rows = getConnection()->query(
        'SELECT ht.dia_semana, MIN(ht.hora_inicio) AS ini, MAX(ht.hora_fim) AS fim
         FROM horarios_trabalho ht
         JOIN barbeiros b ON b.id = ht.barbeiro_id AND b.ativo = 1
         GROUP BY ht.dia_semana'
    )->fetchAll();

    foreach ($rows as $r) {
        $cache[(int) $r['dia_semana']] = ['ini' => substr($r['ini'], 0, 5), 'fim' => substr($r['fim'], 0, 5)];
    }

    return $cache;
}

/** "09:00" vira "9h"; "09:30" vira "9h30". */
function horaCurta(string $hhmm): string
{
    [$h, $m] = explode(':', $hhmm);
    return ((int) $h) . 'h' . ($m === '00' ? '' : $m);
}

/** Ex.: "Segunda a sábado, 9h às 19h". */
function resumoHorarioSemana(): string
{
    $nomes = ['domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado'];
    $abertos = [];
    foreach (getHorariosSemana() as $dia => $h) {
        if ($h) {
            $abertos[$dia] = $h;
        }
    }
    if (!$abertos) {
        return 'Consulte os horários';
    }

    $dias = array_keys($abertos);
    $primeiro = reset($abertos);
    $iguais = count(array_unique(array_map(fn ($h) => $h['ini'] . $h['fim'], $abertos))) === 1;
    $seguidos = ($dias[count($dias) - 1] - $dias[0]) === count($dias) - 1;

    if (!$iguais || !$seguidos) {
        return 'Consulte os horários';
    }

    $faixa = count($dias) === 1
        ? ucfirst($nomes[$dias[0]])
        : ucfirst($nomes[$dias[0]]) . ' a ' . $nomes[$dias[count($dias) - 1]];

    return $faixa . ', ' . horaCurta($primeiro['ini']) . ' às ' . horaCurta($primeiro['fim']);
}

function formatarPreco(float $valor): string
{
    return 'R$ ' . number_format($valor, 2, ',', '.');
}

function formatarDataBR(string $dataIso): string
{
    $dt = DateTime::createFromFormat('Y-m-d', $dataIso);
    return $dt ? $dt->format('d/m/Y') : $dataIso;
}

function formatarHora(string $hora): string
{
    return substr($hora, 0, 5);
}

function nomeDiaSemana(int $dia): string
{
    $dias = ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'];
    return $dias[$dia] ?? '';
}

function e(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

/** Envia uma resposta JSON e encerra a execução. */
function jsonResponse(array $dados, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Responde o JSON imediatamente (com Content-Length, para o navegador não esperar)
 * e só então executa $depois, por exemplo enviar notificações push.
 */
function responderEDepois(array $dados, callable $depois, int $status = 200): void
{
    $corpo = json_encode($dados, JSON_UNESCAPED_UNICODE);

    ignore_user_abort(true);
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Length: ' . strlen($corpo));
    header('Connection: close');
    echo $corpo;

    while (ob_get_level() > 0) {
        ob_end_flush();
    }
    flush();
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    }

    try {
        $depois();
    } catch (Throwable $e) {
        error_log('[pos-resposta] ' . $e->getMessage());
    }
    exit;
}

/** "sex 26/09": dia da semana curto + dia/mês, para avisos. */
function dataCurta(string $dataIso): string
{
    $dt = DateTime::createFromFormat('Y-m-d', $dataIso);
    if (!$dt) {
        return $dataIso;
    }
    $curtos = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'];
    return $curtos[(int) $dt->format('w')] . ' ' . $dt->format('d/m');
}

/** Gera (ou reaproveita) o token CSRF da sessão atual. */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfValido(?string $token): bool
{
    return !empty($_SESSION['csrf_token']) && !empty($token) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Calcula os horários disponíveis de um barbeiro em uma data, considerando
 * a duração do serviço, os agendamentos já existentes e os bloqueios manuais.
 *
 * @return array<int, array{hora: string, disponivel: bool}>
 */
function calcularHorariosDisponiveis(PDO $pdo, int $barbeiroId, string $data, int $duracaoMin): array
{
    $dataObj = DateTime::createFromFormat('Y-m-d', $data);
    if (!$dataObj) {
        return [];
    }

    $diaSemana = (int) $dataObj->format('w');

    $stmt = $pdo->prepare('SELECT hora_inicio, hora_fim FROM horarios_trabalho WHERE barbeiro_id = ? AND dia_semana = ?');
    $stmt->execute([$barbeiroId, $diaSemana]);
    $expediente = $stmt->fetch();

    if (!$expediente) {
        return [];
    }

    $slotMin = (int) getConfig('intervalo_slot_min', '30');
    $antecedenciaMin = (int) getConfig('antecedencia_minima_min', '30');

    $inicioExpediente = DateTime::createFromFormat('Y-m-d H:i:s', $data . ' ' . $expediente['hora_inicio']);
    $fimExpediente = DateTime::createFromFormat('Y-m-d H:i:s', $data . ' ' . $expediente['hora_fim']);

    // Agendamentos já ocupados nesse dia (exceto cancelados)
    $stmt = $pdo->prepare(
        "SELECT hora_inicio, hora_fim FROM agendamentos
         WHERE barbeiro_id = ? AND data = ? AND status != 'cancelado'"
    );
    $stmt->execute([$barbeiroId, $data]);
    $ocupados = $stmt->fetchAll();

    // Bloqueios manuais (folga, almoço, etc.) desse dia
    $stmt = $pdo->prepare('SELECT hora_inicio, hora_fim FROM bloqueios WHERE barbeiro_id = ? AND data = ?');
    $stmt->execute([$barbeiroId, $data]);
    $bloqueios = $stmt->fetchAll();

    $intervalosOcupados = [];
    foreach (array_merge($ocupados, $bloqueios) as $item) {
        if ($item['hora_inicio'] === null || $item['hora_fim'] === null) {
            // bloqueio de dia inteiro
            return [];
        }
        $intervalosOcupados[] = [
            'inicio' => DateTime::createFromFormat('Y-m-d H:i:s', $data . ' ' . $item['hora_inicio']),
            'fim'    => DateTime::createFromFormat('Y-m-d H:i:s', $data . ' ' . $item['hora_fim']),
        ];
    }

    $agora = new DateTime();
    $limiteMinimo = (clone $agora)->modify("+{$antecedenciaMin} minutes");

    $slots = [];
    $cursor = clone $inicioExpediente;

    while (true) {
        $fimSlot = (clone $cursor)->modify("+{$duracaoMin} minutes");
        if ($fimSlot > $fimExpediente) {
            break;
        }

        $disponivel = true;

        if ($cursor < $limiteMinimo) {
            $disponivel = false;
        }

        foreach ($intervalosOcupados as $intervalo) {
            if ($cursor < $intervalo['fim'] && $fimSlot > $intervalo['inicio']) {
                $disponivel = false;
                break;
            }
        }

        $slots[] = [
            'hora' => $cursor->format('H:i'),
            'disponivel' => $disponivel,
        ];

        $cursor->modify("+{$slotMin} minutes");
    }

    return $slots;
}

// Modo demonstração (desligado por padrão; ver config/local.example.php).
require_once __DIR__ . '/demo.php';
demoGarantirDados();
