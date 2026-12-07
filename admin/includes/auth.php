<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/functions.php';
iniciarSessao();

require_once __DIR__ . '/../../includes/functions.php';

function exigirLogin(): void
{
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

function exigirLoginJson(): void
{
    if (empty($_SESSION['admin_id'])) {
        jsonResponse(['erro' => 'Sessão expirada. Faça login novamente.'], 401);
    }
}
