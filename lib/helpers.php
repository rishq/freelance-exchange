<?php
/**
 * Вспомогательные функции: экранирование, форматирование, CSRF, флеш-сообщения.
 */

declare(strict_types=1);

/** Экранирование вывода. Используется во всех шаблонах. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/**
 * Сумма в тенге: 225 000 ₸.
 *
 * Возвращает готовую разметку: знак валюты выводится отдельным span,
 * потому что в моноширинном шрифте глиф ₸ заметно занижен.
 * Выводить без e() — сумма формируется из числа.
 */
function money(float|string|null $amount): string
{
    $value = (float) $amount;
    $decimals = fmod($value, 1.0) > 0.001 ? 2 : 0;
    $number = number_format($value, $decimals, ',', ' ');

    return '<span class="money">' . $number . '<span class="money-cur">₸</span></span>';
}

function short_date(?string $date): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);

    return $ts ? date('d.m.Y', $ts) : '—';
}

function datetime_label(?string $date): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);

    return $ts ? date('d.m.Y, H:i', $ts) : '—';
}

/** «2 дня», «5 дней», «1 день» */
function plural(int $n, array $forms): string
{
    $n = abs($n) % 100;
    $n1 = $n % 10;

    if ($n > 10 && $n < 20) {
        return $forms[2];
    }
    if ($n1 > 1 && $n1 < 5) {
        return $forms[1];
    }
    if ($n1 === 1) {
        return $forms[0];
    }

    return $forms[2];
}

/** Сколько дней осталось до срока (может быть отрицательным). */
function days_left(string $deadline): int
{
    $today = new DateTimeImmutable('today');
    $date = new DateTimeImmutable($deadline);

    return (int) $today->diff($date)->format('%r%a');
}

function deadline_hint(string $deadline, string $status): string
{
    if ($status !== 'open') {
        return short_date($deadline);
    }
    $left = days_left($deadline);

    if ($left < 0) {
        return 'срок истёк ' . short_date($deadline);
    }
    if ($left === 0) {
        return 'срок сегодня';
    }

    $word = plural($left, ['день', 'дня', 'дней']);
    $verb = ($left % 10 === 1 && $left % 100 !== 11) ? 'остался' : 'осталось';

    return $verb . ' ' . $left . ' ' . $word;
}

/** Короткий вариант срока — для карточек в сетке. */
function deadline_short(string $deadline): string
{
    $left = days_left($deadline);

    if ($left < 0) {
        return 'срок истёк';
    }
    if ($left === 0) {
        return 'сегодня';
    }

    return $left . ' ' . plural($left, ['день', 'дня', 'дней']);
}

function excerpt(?string $text, int $limit = 150): string
{
    $text = trim(preg_replace('/\s+/u', ' ', (string) $text));
    if (mb_strlen($text) <= $limit) {
        return $text;
    }

    return rtrim(mb_substr($text, 0, $limit - 1)) . '…';
}

/* ------------------------------------------------------------------ CSRF */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Проверка токена для любого POST-запроса. */
function csrf_verify(): void
{
    $token = $_POST['_csrf'] ?? '';

    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Сессия устарела. Вернитесь на предыдущую страницу и попробуйте снова.');
    }
}

/* ------------------------------------------------------------- Flash-сообщения */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_pull(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $messages;
}
