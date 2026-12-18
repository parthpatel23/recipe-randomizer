<?php
// Shared helpers: sessions, auth, CSRF, escaping, flash messages.

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

require_once __DIR__ . '/db.php';

/** Escape output for HTML. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

/** Redirect to login if the visitor isn't signed in. */
function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function current_user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

/** CSRF token for forms. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function check_csrf(): void
{
    $sent = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        die('Invalid form token. Please go back and try again.');
    }
}

/** One-time messages shown after a redirect. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function show_flash(): string
{
    $html = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $html .= '<div class="alert alert-' . e($f['type']) . ' alert-dismissible fade show" role="alert">'
            . e($f['message'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

/** The user's saved dietary preference: both / veg / nonveg. */
function get_preference(mysqli $conn, int $userId): string
{
    $stmt = $conn->prepare('SELECT preference FROM dietary_preferences WHERE user_id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row['preference'] ?? 'both';
}

/** Find an ingredient by name (case-insensitive), creating it if it doesn't exist. */
function ingredient_id(mysqli $conn, string $name, string $category = 'Other'): int
{
    $name = trim(preg_replace('/\s+/', ' ', $name));
    $stmt = $conn->prepare('SELECT id FROM ingredients WHERE LOWER(name) = LOWER(?)');
    $stmt->bind_param('s', $name);
    $stmt->execute();
    if ($row = $stmt->get_result()->fetch_assoc()) {
        return (int) $row['id'];
    }
    $name = ucwords(strtolower($name));
    $stmt = $conn->prepare('INSERT INTO ingredients (name, category) VALUES (?, ?)');
    $stmt->bind_param('ss', $name, $category);
    $stmt->execute();
    return (int) $stmt->insert_id;
}
