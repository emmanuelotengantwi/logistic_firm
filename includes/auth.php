<?php


require_once __DIR__ . '/bootstrap.php';

function esc(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function set_flash(string $key, string $message): void
{
    $_SESSION['flash'][$key] = $message;
}

function get_flash(string $key): ?string
{
    if (!isset($_SESSION['flash'][$key])) {
        return null;
    }

    $message = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);

    return $message;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function current_user(PDO $pdo): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    static $cachedUser = null;

    if ($cachedUser !== null) {
        return $cachedUser;
    }

    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $cachedUser = $stmt->fetch() ?: null;

    return $cachedUser;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }

    session_destroy();
}

function require_login(PDO $pdo, ?string $role = null): array
{
    $user = current_user($pdo);

    if (!$user) {
        set_flash('error', 'Please login to continue.');
        redirect('/logistic_firm/login.php');
    }

    if ($role !== null && $user['role'] !== $role) {
        redirect('/logistic_firm/dashboard.php');
    }

    return $user;
}

function ensure_guest(PDO $pdo): void
{
    if (current_user($pdo)) {
        redirect('/logistic_firm/dashboard.php');
    }
}

function user_dashboard_path(array $user): string
{
    return $user['role'] === 'admin'
        ? '/logistic_firm/admin/dashboard.php'
        : '/logistic_firm/user/dashboard.php';
}

function generate_shipping_mark(string $mode, int $userId): string
{
    $prefix = strtoupper($mode) === 'SEA' ? 'NAKSEA' : 'NAKAIR';
    $year = date('y');
    $suffix = str_pad((string) $userId, 4, '0', STR_PAD_LEFT);

    return sprintf('%s-%s-%s', $prefix, $year, $suffix);
}

function calculate_shipping_fee(string $shippingMode, float $cbm, float $weightKg): float
{
    if ($shippingMode === 'sea') {
        return round(max(0, $cbm) * SEA_RATE_PER_CBM, 2);
    }

    return round(max(0, $weightKg) * AIR_RATE_PER_KG, 2);
}

function normalize_status(string $status): string
{
    $allowed = ['received', 'in_transit', 'completed'];
    return in_array($status, $allowed, true) ? $status : 'received';
}



