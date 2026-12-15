<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Exige sessão de bibliotecário; redireciona para login quando ausente. */
function require_login(): void
{
    if (empty($_SESSION['usuario_id'])) {
        header('Location: login.php?msg=sessao');
        exit;
    }
}

/** Impede que usuário logado veja novamente a página de login. */
function require_guest(): void
{
    if (!empty($_SESSION['usuario_id'])) {
        header('Location: dashboard.php');
        exit;
    }
}

/** Nome do operador para exibição no topo. */
function operador_nome(): string
{
    return (string) ($_SESSION['usuario_nome'] ?? 'Bibliotecário');
}
