<?php
/**
 * Каталог открытых заданий с фильтром по категории, поиском и сортировкой.
 */

require __DIR__ . '/bootstrap.php';

$categorySlug = isset($_GET['category']) ? trim((string) $_GET['category']) : '';
$query = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$sort = $_GET['sort'] ?? 'new';
$sort = in_array($sort, ['new', 'budget', 'deadline'], true) ? $sort : 'new';

$activeCategory = category_by_slug($categorySlug);
if ($categorySlug !== '' && !$activeCategory) {
    $categorySlug = '';
}

$tasks = find_tasks([
    'category' => $categorySlug,
    'q' => $query,
    'sort' => $sort,
]);

$counts = category_counts();
$totalOpen = array_sum($counts);
$headCount = $activeCategory ? ($counts[$activeCategory['slug']] ?? 0) : $totalOpen;

$pageTitle = $activeCategory ? $activeCategory['name'] . ' — задания' : 'Открытые задания';
$active = 'tasks';

require __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="container">
        <nav class="breadcrumb" aria-label="Хлебные крошки">
            <a href="index.php">Главная</a>
            <?= icon('chevron-right') ?>
            <span><?= $activeCategory ? e($activeCategory['name']) : 'Задания' ?></span>
        </nav>

        <div class="split" style="align-items: end;">
            <div>
                <p class="eyebrow"><?= $headCount ?> <?= e(plural($headCount, ['открытое задание', 'открытых задания', 'открытых заданий'])) ?></p>
                <h1><?= $activeCategory ? e($activeCategory['name']) : 'Открытые задания' ?></h1>
            </div>
            <p class="lead" style="margin-bottom: 6px;">
                Откликнуться может любой зарегистрированный исполнитель. Один исполнитель — один отклик на задание.
            </p>
        </div>
    </div>
</section>

<section class="section section--tight">
    <div class="container">
        <form class="filters" method="get" action="tasks.php" role="search">
            <div class="search-field">
                <?= icon('search') ?>
                <label class="visually-hidden" for="q">Поиск по заданиям</label>
                <input type="search" id="q" name="q" value="<?= e($query) ?>" placeholder="Поиск: вёрстка, тексты, реклама…">
            </div>

            <?php if ($categorySlug !== ''): ?>
                <input type="hidden" name="category" value="<?= e($categorySlug) ?>">
            <?php endif; ?>

            <label class="visually-hidden" for="sort">Сортировка</label>
            <select class="select" id="sort" name="sort" data-autosubmit style="width: auto; min-width: 190px;">
                <option value="new"<?= $sort === 'new' ? ' selected' : '' ?>>Сначала новые</option>
                <option value="budget"<?= $sort === 'budget' ? ' selected' : '' ?>>Бюджет: больше</option>
                <option value="deadline"<?= $sort === 'deadline' ? ' selected' : '' ?>>Срок: раньше</option>
            </select>

            <button class="btn btn--dark" type="submit">Найти</button>
        </form>

        <div class="chips">
            <a class="chip<?= $categorySlug === '' ? ' is-active' : '' ?>"
               href="tasks.php<?= $query !== '' ? '?q=' . urlencode($query) . '&sort=' . e($sort) : '' ?>">
                Все <span><?= $totalOpen ?></span>
            </a>
            <?php foreach (categories() as $category): ?>
                <?php
                $link = 'tasks.php?category=' . urlencode($category['slug']);
                if ($query !== '') {
                    $link .= '&q=' . urlencode($query);
                }
                if ($sort !== 'new') {
                    $link .= '&sort=' . urlencode($sort);
                }
                ?>
                <a class="chip<?= $categorySlug === $category['slug'] ? ' is-active' : '' ?>" href="<?= e($link) ?>">
                    <?= e($category['name']) ?> <span><?= $counts[$category['slug']] ?? 0 ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($tasks): ?>
            <p class="muted mb-2" style="font-size: .84rem;">
                Найдено: <?= count($tasks) ?>. <?= $query !== '' ? 'По запросу «' . e($query) . '».' : '' ?>
            </p>

            <div class="grid grid--3">
                <?php foreach ($tasks as $task): ?>
                    <?php include __DIR__ . '/includes/task-card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty">
                <?= icon('inbox', 'empty-icon') ?>
                <h3>Ничего не нашлось</h3>
                <p>
                    <?= $query !== ''
                        ? 'По запросу «' . e($query) . '» открытых заданий нет. Попробуйте другую формулировку или сбросьте фильтры.'
                        : 'В этой категории пока нет открытых заданий. Загляните позже или посмотрите другие направления.' ?>
                </p>
                <a class="btn btn--outline" href="tasks.php">Сбросить фильтры</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
