<?php
/**
 * Главная страница: витрина биржи.
 */

require __DIR__ . '/bootstrap.php';

$pageTitle = 'Работа и исполнители';
$pageDescription = 'Фриланс-биржа «Подряд»: заказчики публикуют задания, исполнители отправляют отклики. Прозрачные статусы, бюджет и сроки.';
$active = '';

$stats = platform_stats();
$categories = categories();
$counts = category_counts();
$latest = array_slice(find_tasks(['sort' => 'new']), 0, 6);
$people = freelancers(3);

require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container split">
        <div>
            <p class="eyebrow">Биржа заданий и исполнителей</p>
            <h1 class="hero-title">
                Работа находит<br>
                <em>своего</em> человека
            </h1>
            <p class="lead">
                Заказчик публикует задание с бюджетом и сроком, исполнитель отправляет отклик.
                Дальше — выбор, статус «В работе» и закрытие. Всё видно обеим сторонам.
            </p>

            <div class="hero-actions">
                <a class="btn btn--dark" href="tasks.php">
                    Смотреть задания
                    <?= icon('arrow-right') ?>
                </a>
                <?php if (current_user() && current_user()['role'] === 'customer'): ?>
                    <a class="btn btn--outline" href="task-new.php"><?= icon('plus') ?> Опубликовать задание</a>
                <?php else: ?>
                    <a class="btn btn--outline" href="register.php">Стать исполнителем</a>
                <?php endif; ?>
            </div>

            <p class="hero-note">
                <?= icon('check-circle') ?>
                Регистрация занимает минуту. Роль выбирается один раз — заказчик или исполнитель.
            </p>
        </div>

        <aside class="ledger" aria-label="Сводка по бирже">
            <div class="ledger-head">
                <span class="ledger-title">Сводка биржи</span>
                <span class="live-dot">онлайн</span>
            </div>

            <div class="ledger-stats">
                <div class="ledger-stat">
                    <b><?= $stats['open'] ?></b>
                    <span>открытых заданий</span>
                </div>
                <div class="ledger-stat">
                    <b><?= $stats['freelancers'] ?></b>
                    <span>исполнителей</span>
                </div>
                <div class="ledger-stat">
                    <b><?= money(round($stats['avg_budget'], -3)) ?></b>
                    <span>средний бюджет</span>
                </div>
            </div>

            <div class="ledger-list">
                <?php foreach (array_slice($latest, 0, 3) as $task): ?>
                    <a class="ledger-row" href="task.php?id=<?= (int) $task['id'] ?>">
                        <span class="ledger-row-main">
                            <span class="ledger-row-title"><?= e($task['title']) ?></span>
                            <span class="ledger-row-meta"><?= e($task['category_name']) ?> · <?= e(deadline_short($task['deadline'])) ?></span>
                        </span>
                        <span class="ledger-row-price"><?= money($task['budget']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="ledger-foot">
                <a href="tasks.php">Все открытые задания →</a>
            </div>
        </aside>
    </div>
</section>

<section class="section section-rule" id="categories">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Категории</p>
                <h2>Где ищут людей</h2>
            </div>
            <p>Шесть направлений — от вёрстки книги до настройки рекламы. Выберите своё или откройте весь каталог.</p>
        </div>

        <div class="grid grid--3">
            <?php foreach ($categories as $index => $category): ?>
                <?php $total = $counts[$category['slug']] ?? 0; ?>
                <a class="category-card reveal" href="tasks.php?category=<?= e($category['slug']) ?>">
                    <span class="category-index"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?> / 06</span>
                    <div>
                        <h3><?= e($category['name']) ?></h3>
                        <?php if (!empty($category['description'])): ?>
                            <p class="category-desc"><?= e($category['description']) ?></p>
                        <?php endif; ?>
                    </div>
                    <span class="category-card-foot">
                        <span><?= $total ?> <?= e(plural($total, ['задание', 'задания', 'заданий'])) ?></span>
                        <?= icon('arrow-right') ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-rule">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Исполнители</p>
                <h2>Кто уже на бирже</h2>
            </div>
            <p>У каждого — своя специализация, число откликов и завершённых работ. Так видно, кто на бирже давно, а кто только начал.</p>
        </div>

        <?php if ($people): ?>
        <div class="grid grid--3 grid--people">
            <?php foreach ($people as $person): ?>
                <?php
                $done = (int) $person['completed'];
                $replies = (int) $person['responses_total'];
                ?>
                <article class="pro-card reveal">
                    <div class="pro-photo">
                        <img src="<?= e($person['avatar']) ?>"
                             alt="<?= e($person['name']) ?>, <?= e($person['headline']) ?>"
                             width="800" height="1200" loading="lazy">
                    </div>
                    <div class="pro-body">
                        <h3><?= e($person['name']) ?></h3>
                        <p class="pro-role"><?= e($person['headline']) ?></p>
                        <div class="pro-meta">
                            <span><?= $done ?> <?= e(plural($done, ['работа', 'работы', 'работ'])) ?></span>
                            <span><?= $replies ?> <?= e(plural($replies, ['отклик', 'отклика', 'откликов'])) ?></span>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<section class="section section-rule">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Свежее</p>
                <h2>Новые задания</h2>
            </div>
            <a class="link-arrow" href="tasks.php">Весь каталог <?= icon('arrow-right') ?></a>
        </div>

        <?php if ($latest): ?>
            <div class="grid grid--3">
                <?php foreach ($latest as $task): ?>
                    <?php include __DIR__ . '/includes/task-card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty">
                <?= icon('inbox', 'empty-icon') ?>
                <h3>Пока ни одного задания</h3>
                <p>Опубликуйте первое — исполнители увидят его в каталоге сразу.</p>
                <a class="btn btn--primary" href="register.php">Создать аккаунт заказчика</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section section-rule" id="how">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Как это работает</p>
                <h2>Три шага до работы</h2>
            </div>
            <p>Никаких переговоров в мессенджерах: задание, отклик и выбор исполнителя фиксируются в системе.</p>
        </div>

        <div class="steps">
            <div class="step">
                <div class="step-num">01</div>
                <h3>Задание</h3>
                <p>Заказчик указывает категорию, описание, ожидаемый результат, бюджет и срок. Задание сразу попадает в каталог.</p>
            </div>
            <div class="step">
                <div class="step-num">02</div>
                <h3>Отклики</h3>
                <p>Исполнители присылают сообщение, свою цену и срок. Один исполнитель — один отклик на задание.</p>
            </div>
            <div class="step">
                <div class="step-num">03</div>
                <h3>Выбор</h3>
                <p>Заказчик выбирает одного исполнителя. Задание переходит в статус «В работе», приём откликов закрывается.</p>
            </div>
        </div>

        <div class="grid grid--2 mt-4">
            <div class="panel">
                <p class="panel-title">Заказчику</p>
                <ul style="margin: 0; padding-left: 18px; font-size: 0.92rem; color: var(--color-text-soft); line-height: 1.7;">
                    <li>Публикация задания и правка до выбора исполнителя</li>
                    <li>Все отклики в одном списке, с ценой и сроком</li>
                    <li>Статусы: «Открыто» → «В работе» → «Завершено»</li>
                </ul>
            </div>
            <div class="panel">
                <p class="panel-title">Исполнителю</p>
                <ul style="margin: 0; padding-left: 18px; font-size: 0.92rem; color: var(--color-text-soft); line-height: 1.7;">
                    <li>Каталог открытых заданий с фильтром по категории</li>
                    <li>Отклик с предложенной стоимостью и сроком</li>
                    <li>Статус каждого отклика в личном кабинете</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<section class="section section--tight">
    <div class="container">
        <div class="cta-band">
            <div>
                <p class="eyebrow" style="color: rgba(251,249,245,.55);">Есть задача?</p>
                <h2>Опишите её за пять минут</h2>
                <p>Категория, бюджет и срок — этого достаточно, чтобы получить первые отклики сегодня.</p>
            </div>
            <a class="btn btn--primary" href="<?= current_user() && current_user()['role'] === 'customer' ? 'task-new.php' : 'register.php' ?>">
                <?= current_user() && current_user()['role'] === 'customer' ? 'Опубликовать задание' : 'Начать' ?>
                <?= icon('arrow-right') ?>
            </a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
