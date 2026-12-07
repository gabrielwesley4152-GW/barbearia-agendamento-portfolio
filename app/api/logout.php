<?php
declare(strict_types=1);

require_once __DIR__ . '/_boot.php';
apenasMetodo('POST');

$_SESSION = [];
session_destroy();
jsonResponse(['sucesso' => true]);
