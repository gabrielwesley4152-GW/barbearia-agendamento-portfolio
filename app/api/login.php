<?php
declare(strict_types=1);

require_once __DIR__ . '/_boot.php';
apenasMetodo('POST');

$in = lerJson();
$usuario = trim((string) ($in['usuario'] ?? ''));
$senha = (string) ($in['senha'] ?? '');

$stmt = getConnection()->prepare('SELECT * FROM admins WHERE usuario = ?');
$stmt->execute([$usuario]);
$admin = $stmt->fetch();

if ($admin && password_verify($senha, $admin['senha_hash'])) {
    session_regenerate_id(true);
    $_SESSION['admin_id'] = $admin['id'];
    $_SESSION['admin_nome'] = $admin['nome'];
    jsonResponse(['sucesso' => true, 'nome' => $admin['nome']]);
}

usleep(700000); // freia tentativas em sequência
jsonResponse(['erro' => 'Usuário ou senha incorretos.'], 401);
