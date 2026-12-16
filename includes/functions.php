<?php
declare(strict_types=1);

/** Escapa saída HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Redireciona e encerra a execução. */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/** Armazena mensagem flash na sessão. */
function set_flash(string $type, string $title, string $text = ''): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $_SESSION['flash'] = [
        'type' => $type,
        'title' => $title,
        'text' => $text,
    ];
}

/** Consome e retorna a mensagem flash. */
function get_flash(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/** Ícone simples para alertas. */
function alert_icon(string $type): string
{
    $paths = [
        'success' => '<path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"',
        'error' => '<path d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"',
        'warning' => '<path d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"',
        'info' => '<path d="M12 16v-4m0-4h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z"',
    ];
    $path = $paths[$type] ?? $paths['info'];
    return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">' . $path . ' stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
}

/** Renderiza alerta no padrão BiblioFácil. */
function render_alert(string $type, string $title, string $text = ''): string
{
    $allowed = ['success', 'error', 'warning', 'info'];
    $type = in_array($type, $allowed, true) ? $type : 'info';
    $role = $type === 'error' ? 'alert' : 'status';
    $html = '<div class="app-alert app-alert-' . $type . '" role="' . $role . '">';
    $html .= '<span class="app-alert-icon" aria-hidden="true">' . alert_icon($type) . '</span>';
    $html .= '<div><p class="app-alert-title">' . e($title) . '</p>';
    if ($text !== '') {
        $html .= '<p class="app-alert-text">' . e($text) . '</p>';
    }
    $html .= '</div></div>';
    return $html;
}

/** Data para o operador: DD/MM/AAAA. */
function format_date(?string $date): string
{
    if ($date === null || $date === '' || $date === '0000-00-00') {
        return '—';
    }
    $parts = explode('-', $date);
    if (count($parts) !== 3 || !checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0])) {
        return '—';
    }
    return $parts[2] . '/' . $parts[1] . '/' . $parts[0];
}

/** Data de hoje no servidor (YYYY-MM-DD). */
function today(): string
{
    return date('Y-m-d');
}

/** Soma (ou subtrai) dias em uma data YYYY-MM-DD. */
function add_days(string $date, int $days): string
{
    $dt = new DateTimeImmutable($date);
    return $dt->modify(($days >= 0 ? '+' : '') . $days . ' days')->format('Y-m-d');
}

/** Bloqueio vigente: bloqueado_ate >= hoje. */
function is_blocked(?string $date): bool
{
    return $date !== null && $date !== '' && $date >= today();
}

/** Badge de status com texto explícito (não depende só de cor). */
function badge(string $text, string $kind = 'info'): string
{
    $allowed = ['success', 'info', 'warning', 'error'];
    $kind = in_array($kind, $allowed, true) ? $kind : 'info';
    return '<span class="badge badge-' . $kind . '">' . e($text) . '</span>';
}

/** Gera código alfanumérico aleatório para exemplar. */
function generate_exemplar_code(int $length = 8): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $max = strlen($chars) - 1;
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $chars[random_int(0, $max)];
    }
    return $code;
}
