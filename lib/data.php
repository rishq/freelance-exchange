<?php
/**
 * Выборки из базы. Вся работа с данными — через подготовленные выражения.
 */

declare(strict_types=1);

function categories(): array
{
    static $rows = null;
    if ($rows === null) {
        $rows = db($GLOBALS['config'])
            ->query('SELECT id, slug, name, description FROM categories ORDER BY sort_order, name')
            ->fetchAll();
    }

    return $rows;
}

function category_by_slug(?string $slug): ?array
{
    if (!$slug) {
        return null;
    }
    foreach (categories() as $category) {
        if ($category['slug'] === $slug) {
            return $category;
        }
    }

    return null;
}

/** Подписи и оформление статусов задания. */
function task_status(string $status): array
{
    return match ($status) {
        'open' => ['label' => 'Открыто', 'class' => 'is-open'],
        'in_progress' => ['label' => 'В работе', 'class' => 'is-progress'],
        'completed' => ['label' => 'Завершено', 'class' => 'is-done'],
        default => ['label' => 'Черновик', 'class' => ''],
    };
}

function response_status(string $status): array
{
    return match ($status) {
        'accepted' => ['label' => 'Выбран', 'class' => 'is-accepted'],
        'rejected' => ['label' => 'Отклонён', 'class' => 'is-rejected'],
        default => ['label' => 'На рассмотрении', 'class' => 'is-pending'],
    };
}

/**
 * Каталог открытых заданий с фильтрами.
 *
 * @param array{category?:string,q?:string,sort?:string} $filters
 */
function find_tasks(array $filters = []): array
{
    $sql = "SELECT t.*, c.name AS category_name, c.slug AS category_slug,
                   u.name AS customer_name,
                   EXISTS(SELECT 1 FROM favorites f WHERE f.user_id = ? AND f.task_id = t.id) AS is_favorite,
                   (SELECT COUNT(*) FROM responses r WHERE r.task_id = t.id) AS responses_total
            FROM tasks t
            JOIN categories c ON c.id = t.category_id
            JOIN users u ON u.id = t.customer_id
            WHERE t.status = 'open'";
    $params = [current_user()['id'] ?? null];

    if (!empty($filters['category'])) {
        $sql .= ' AND c.slug = ?';
        $params[] = $filters['category'];
    }

    if (!empty($filters['q'])) {
        $sql .= ' AND (t.title LIKE ? OR t.description LIKE ?)';
        $like = '%' . $filters['q'] . '%';
        $params[] = $like;
        $params[] = $like;
    }

    $sql .= match ($filters['sort'] ?? 'new') {
        'budget' => ' ORDER BY t.budget DESC, t.created_at DESC',
        'deadline' => ' ORDER BY t.deadline ASC, t.created_at DESC',
        default => ' ORDER BY t.created_at DESC',
    };

    $sql .= ' LIMIT 60';

    $stmt = db($GLOBALS['config'])->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function find_task(int $id): ?array
{
    $stmt = db($GLOBALS['config'])->prepare(
        "SELECT t.*, c.name AS category_name, c.slug AS category_slug,
                EXISTS(SELECT 1 FROM favorites fav WHERE fav.user_id = ? AND fav.task_id = t.id) AS is_favorite,
                u.name AS customer_name, u.email AS customer_email, u.created_at AS customer_since,
                u.avatar AS customer_avatar, f.name AS freelancer_name, f.avatar AS freelancer_avatar,
                (SELECT COUNT(*) FROM responses r WHERE r.task_id = t.id) AS responses_total
         FROM tasks t
         JOIN categories c ON c.id = t.category_id
         JOIN users u ON u.id = t.customer_id
         LEFT JOIN users f ON f.id = t.freelancer_id
         WHERE t.id = ? LIMIT 1"
    );
    $stmt->execute([current_user()['id'] ?? null, $id]);
    $task = $stmt->fetch();

    return $task ?: null;
}

function task_responses(int $taskId): array
{
    $stmt = db($GLOBALS['config'])->prepare(
        "SELECT r.*, u.name AS freelancer_name, u.headline AS freelancer_headline, u.avatar AS freelancer_avatar
         FROM responses r
         JOIN users u ON u.id = r.freelancer_id
         WHERE r.task_id = ?
         ORDER BY (r.status = 'accepted') DESC, r.created_at ASC"
    );
    $stmt->execute([$taskId]);

    return $stmt->fetchAll();
}

function freelancer_response(int $taskId, int $freelancerId): ?array
{
    $stmt = db($GLOBALS['config'])->prepare(
        'SELECT * FROM responses WHERE task_id = ? AND freelancer_id = ? LIMIT 1'
    );
    $stmt->execute([$taskId, $freelancerId]);

    return $stmt->fetch() ?: null;
}

function customer_tasks(int $customerId): array
{
    $stmt = db($GLOBALS['config'])->prepare(
        "SELECT t.*, c.name AS category_name,
                (SELECT COUNT(*) FROM responses r WHERE r.task_id = t.id) AS responses_total,
                (SELECT COUNT(*) FROM responses r WHERE r.task_id = t.id AND r.status = 'pending') AS responses_new
         FROM tasks t
         JOIN categories c ON c.id = t.category_id
         WHERE t.customer_id = ?
         ORDER BY FIELD(t.status, 'in_progress', 'open', 'completed'), t.created_at DESC"
    );
    $stmt->execute([$customerId]);

    return $stmt->fetchAll();
}

function freelancer_responses(int $freelancerId): array
{
    $stmt = db($GLOBALS['config'])->prepare(
        "SELECT r.*, t.title AS task_title, t.status AS task_status, t.budget AS task_budget,
                c.name AS category_name, u.name AS customer_name
         FROM responses r
         JOIN tasks t ON t.id = r.task_id
         JOIN categories c ON c.id = t.category_id
         JOIN users u ON u.id = t.customer_id
         WHERE r.freelancer_id = ?
         ORDER BY FIELD(r.status, 'accepted', 'pending', 'rejected'), r.created_at DESC"
    );
    $stmt->execute([$freelancerId]);

    return $stmt->fetchAll();
}

/** Сводка для кабинета заказчика. */
function customer_stats(int $customerId): array
{
    $stmt = db($GLOBALS['config'])->prepare(
        "SELECT
            COUNT(*) AS total,
            SUM(status = 'open') AS open_count,
            SUM(status = 'in_progress') AS progress_count,
            SUM(status = 'completed') AS done_count,
            COALESCE(SUM(budget), 0) AS budget_total
         FROM tasks WHERE customer_id = ?"
    );
    $stmt->execute([$customerId]);
    $row = $stmt->fetch();

    $stmt = db($GLOBALS['config'])->prepare(
        "SELECT COUNT(*) FROM responses r JOIN tasks t ON t.id = r.task_id WHERE t.customer_id = ?"
    );
    $stmt->execute([$customerId]);

    $row['responses_total'] = (int) $stmt->fetchColumn();

    return array_map('intval', $row);
}

/** Сводка для кабинета исполнителя. */
function freelancer_stats(int $freelancerId): array
{
    $stmt = db($GLOBALS['config'])->prepare(
        "SELECT
            COUNT(*) AS total,
            SUM(status = 'pending') AS pending_count,
            SUM(status = 'accepted') AS accepted_count,
            SUM(status = 'rejected') AS rejected_count
         FROM responses WHERE freelancer_id = ?"
    );
    $stmt->execute([$freelancerId]);
    $row = $stmt->fetch();

    $stmt = db($GLOBALS['config'])->prepare(
        "SELECT COUNT(*) FROM tasks WHERE freelancer_id = ? AND status = 'in_progress'"
    );
    $stmt->execute([$freelancerId]);
    $row['in_work'] = (int) $stmt->fetchColumn();

    $stmt = db($GLOBALS['config'])->prepare(
        "SELECT COUNT(*) FROM tasks WHERE freelancer_id = ? AND status = 'completed'"
    );
    $stmt->execute([$freelancerId]);
    $row['completed'] = (int) $stmt->fetchColumn();

    return array_map('intval', $row);
}

/** Цифры для главной страницы. */
function platform_stats(): array
{
    $pdo = db($GLOBALS['config']);

    $open = (int) $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'open'")->fetchColumn();
    $freelancers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'freelancer'")->fetchColumn();
    $done = (int) $pdo->query("SELECT COUNT(*) FROM tasks WHERE status = 'completed'")->fetchColumn();
    $avg = (float) $pdo->query("SELECT COALESCE(AVG(budget), 0) FROM tasks WHERE status = 'open'")->fetchColumn();

    return [
        'open' => $open,
        'freelancers' => $freelancers,
        'completed' => $done,
        'avg_budget' => $avg,
    ];
}

/** Исполнители с фото — для витрины на главной. */
function freelancers(int $limit = 3): array
{
    $stmt = db($GLOBALS['config'])->prepare(
        "SELECT u.id, u.name, u.headline, u.avatar,
                (SELECT COUNT(*) FROM tasks t WHERE t.freelancer_id = u.id AND t.status = 'completed') AS completed,
                (SELECT COUNT(*) FROM responses r WHERE r.freelancer_id = u.id) AS responses_total
         FROM users u
         WHERE u.role = 'freelancer' AND u.avatar IS NOT NULL
         ORDER BY completed DESC, u.id
         LIMIT " . max(1, $limit)
    );
    $stmt->execute();

    return $stmt->fetchAll();
}

/** Количество открытых заданий по категориям. */
function category_counts(): array
{
    $rows = db($GLOBALS['config'])->query(
        "SELECT c.slug, COUNT(t.id) AS total
         FROM categories c
         LEFT JOIN tasks t ON t.category_id = c.id AND t.status = 'open'
         GROUP BY c.slug"
    )->fetchAll();

    $map = [];
    foreach ($rows as $row) {
        $map[$row['slug']] = (int) $row['total'];
    }

    return $map;
}
