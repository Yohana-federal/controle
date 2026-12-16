<?php
declare(strict_types=1);

require __DIR__ . '/includes/auth.php';

// Página inicial: direciona conforme autenticação.
if (!empty($_SESSION['bibliotecario_id'])) {
    header('Location: dashboard.php');
    exit;
}

header('Location: login.php');
exit;
