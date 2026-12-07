<?php
declare(strict_types=1);

require_once __DIR__ . '/../../admin/includes/auth.php';

header('Cache-Control: no-store');

/** Corpo JSON da requisição (ou array vazio). */
function lerJson(): array
{
    $dados = json_decode((string) file_get_contents('php://input'), true);
    return is_array($dados) ? $dados : [];
}

function apenasMetodo(string $metodo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $metodo) {
        jsonResponse(['erro' => 'Método não permitido.'], 405);
    }
}
