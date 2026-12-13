<?php
/**
 * Аутентификация и проверка прав.
 *
 * Роль хранится в users.role: customer (заказчик) или freelancer (исполнитель).
 */

declare(strict_types=1);

function current_user(): ?array
{
    static $user = false;

    if ($user !== false) {
        return $user;
    }

    $id = $_SESSION['uid'] ?? null;
    if (!$id) {
        return $user = null;
    }

    $stmt = db($GLOBALS['config'])->prepare(
        'SELECT id, name, email, role, headline, avatar, created_at FROM users WHERE id = ? LIMIT 1'
    );
    $stmt->execute([$id]);
    $found = $stmt->fetch();

    if (!$found) {
        unset($_SESSION['uid']);
        return $user = null;
    }

    return $user = $found;
}

function login_user(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $id;
}

function logout_user(): void
{
    // Данные сессии очищаем, но саму сессию сохраняем — она нужна для флеш-сообщения.
    $_SESSION = [];
    session_regenerate_id(true);
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? '/';
        flash('info', 'Войдите, чтобы продолжить.');
        redirect('login.php');
    }

    return $user;
}

function require_role(string $role): array
{
    $user = require_login();
    if ($user['role'] !== $role) {
        http_response_code(403);
        $GLOBALS['forbidden_message'] = $role === 'customer'
            ? 'Эта страница доступна только заказчикам.'
            : 'Эта страница доступна только исполнителям.';
        include __DIR__ . '/../includes/error-403.php';
        exit;
    }

    return $user;
}

function role_label(?string $role): string
{
    return match ($role) {
        'customer' => 'Заказчик',
        'freelancer' => 'Исполнитель',
        default => '—',
    };
}

function avatar(string $name, ?string $photo): string
{
    if ($photo) {
        return '<img class="avatar" src="' . e($photo) . '" alt="">';
    }
    return '<span class="avatar" aria-hidden="true">' . e(initials($name)) . '</span>';
}

/** Инициалы для аватара. */
function initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $letters = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $letters .= mb_strtoupper(mb_substr($part, 0, 1));
    }

    return $letters !== '' ? $letters : '—';
}
