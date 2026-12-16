<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Exige sessão autenticada; redireciona para login quando ausente. */
function require_login(): void
{
    if (empty($_SESSION['bibliotecario_id'])) {
        header('Location: login.php?msg=sessao');
        exit;
    }
}

/** Impede que usuário logado veja novamente a página de login. */
function require_guest(): void
{
    if (!empty($_SESSION['bibliotecario_id'])) {
        header('Location: dashboard.php');
        exit;
    }
}

/** Perfil do bibliotecário autenticado ('admin' ou 'operador'). */
function operador_perfil(): string
{
    return (string) ($_SESSION['bibliotecario_perfil'] ?? '');
}

/** Exige perfil admin. */
function require_admin(): void
{
    require_login();
    if (operador_perfil() !== 'admin') {
        header('Location: dashboard.php');
        exit;
    }
}

/** Nome/usuário do operador para exibição no topo. */
function operador_nome(): string
{
    return (string) ($_SESSION['bibliotecario_usuario'] ?? 'Bibliotecário');
}

/** E-mail do usuário autenticado (sessão). */
function operador_email(): string
{
    return (string) ($_SESSION['bibliotecario_email'] ?? '');
}
