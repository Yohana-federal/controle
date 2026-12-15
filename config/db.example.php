<?php
declare(strict_types=1);

/*
 * EXEMPLO DE CONEXÃO — copie este arquivo para config/db.php e ajuste.
 * Não versionar credenciais reais.
 */

try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=bibliofacil;charset=utf8mb4',
        'seu_usuario',
        'sua_senha',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    error_log('BiblioFácil - falha ao conectar: ' . $e->getMessage());
    http_response_code(500);
    echo 'Não foi possível conectar ao banco de dados. Verifique config/db.php.';
    exit;
}

return $pdo;
