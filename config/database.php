<?php
declare(strict_types=1);

// Nilai bawaan untuk XAMPP lokal. Variabel lingkungan dapat menggantinya.
function db(): PDO
{
    static $pdo;
    if (!$pdo) {
        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: '3306';
        $name = getenv('DB_NAME') ?: 'sejuk_ac';
        $localFile = dirname(__DIR__, 3) . '/sejukac-local.php';
        $local = is_file($localFile) ? require $localFile : [];
        $user = getenv('DB_USER') ?: ($local['user'] ?? 'sejuk_app');
        $password = getenv('DB_PASS');
        if ($password === false) {
            $password = getenv('DB_USER') ? '' : ($local['password'] ?? '');
        }
        $pdo = new PDO(
            "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
            $user,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }
    return $pdo;
}

function query(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}
