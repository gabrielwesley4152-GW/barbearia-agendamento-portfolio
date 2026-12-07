<?php
declare(strict_types=1);

// Configuração do servidor (banco, modo demonstração). Copie config/local.example.php
// para config/local.php e preencha; esse arquivo não vai para o Git.
if (is_file(__DIR__ . '/local.php')) {
    require_once __DIR__ . '/local.php';
}

defined('DB_HOST') || define('DB_HOST', 'localhost');
defined('DB_NAME') || define('DB_NAME', 'barbearia_db');
defined('DB_USER') || define('DB_USER', 'root');
defined('DB_PASS') || define('DB_PASS', '');
defined('DB_CHARSET') || define('DB_CHARSET', 'utf8mb4');

/**
 * Retorna uma conexão PDO única (singleton) para todo o request.
 */
function getConnection(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            // Mesmo fuso do PHP (America/Sao_Paulo, sem horário de verão desde 2019),
            // para o CURRENT_TIMESTAMP do banco bater mesmo em servidor configurado em UTC.
            $pdo->exec("SET time_zone = '-03:00'");
        } catch (PDOException $e) {
            http_response_code(500);
            die('Erro ao conectar ao banco de dados. Verifique config/database.php e se o MySQL está ativo.');
        }
    }

    return $pdo;
}
