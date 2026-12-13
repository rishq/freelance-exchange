<?php
/**
 * Установка базы данных и демонстрационных данных.
 *
 * Запуск:  php database/install.php
 *
 * Скрипт пересоздаёт таблицы (данные удаляются) и наполняет базу
 * демонстрационным набором: пользователи, категории, задания, отклики.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit('Скрипт запускается только из консоли: php database/install.php');
}

$config = require __DIR__ . '/../config.php';
require __DIR__ . '/../lib/db.php';

$cfg = $config['db'];

try {
    $root = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=%s', $cfg['host'], $cfg['port'], $cfg['charset']),
        $cfg['user'],
        $cfg['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    fwrite(STDERR, "Не удалось подключиться к MySQL: {$e->getMessage()}\n");
    fwrite(STDERR, "Проверьте параметры в config.php (host, port, user, pass).\n");
    exit(1);
}

$root->exec(
    sprintf(
        'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
        $cfg['name']
    )
);
$root->exec(sprintf('USE `%s`', $cfg['name']));

$schema = file_get_contents(__DIR__ . '/schema.sql');
if ($schema === false) {
    fwrite(STDERR, "Не найден файл database/schema.sql\n");
    exit(1);
}

$root->exec($schema);
$root->exec(file_get_contents(__DIR__ . '/features.sql'));
$pdo = db($config);

/* --------------------------------------------------------------- категории */

$categories = [
    ['design', 'Дизайн', 'Обложки, айдентика, вёрстка, иллюстрации', 10],
    ['dev', 'Разработка', 'Сайты, боты, интеграции, автоматизация', 20],
    ['text', 'Тексты', 'Статьи, редактура, корректура, сценарии', 30],
    ['marketing', 'Маркетинг', 'Реклама, соцсети, аналитика, запуски', 40],
    ['video', 'Видео и аудио', 'Съёмка, монтаж, звук, анимация', 50],
    ['engineering', 'Инженерия', 'Чертежи, расчёты, прототипы, 3D', 60],
];

$stmt = $pdo->prepare('INSERT INTO categories (slug, name, description, sort_order) VALUES (?, ?, ?, ?)');
foreach ($categories as $category) {
    $stmt->execute($category);
}

$catIds = [];
foreach ($pdo->query('SELECT id, slug FROM categories') as $row) {
    $catIds[$row['slug']] = (int) $row['id'];
}

/* ------------------------------------------------------------- пользователи */

$password = password_hash('demo1234', PASSWORD_DEFAULT);
$now = date('Y-m-d H:i:s');

$users = [
    ['Анна Северова', 'customer@demo.ru', 'customer', 'Издательство «Литограф»', null, '-45 days'],
    ['Илья Ковалёв', 'freelancer@demo.ru', 'freelancer', 'Frontend-разработчик, 6 лет опыта', 'assets/img/people/ilya.jpg', '-38 days'],
    ['Максим Орлов', 'orlov@demo.ru', 'customer', 'Студия мебели «Фанера»', null, '-30 days'],
    ['Полина Гущина', 'polina@demo.ru', 'freelancer', 'Графический дизайнер и иллюстратор', 'assets/img/people/polina.jpg', '-22 days'],
    ['Артём Белов', 'artem@demo.ru', 'freelancer', 'Копирайтер, редактор, технические тексты', 'assets/img/people/artem.jpg', '-15 days'],
    ['Дарья Лебедева', 'darya@demo.ru', 'customer', 'Кофейня «Пар»', null, '-9 days'],
];

$stmt = $pdo->prepare(
    'INSERT INTO users (name, email, password_hash, role, headline, avatar, created_at)
     VALUES (?, ?, ?, ?, ?, ?, ?)'
);
foreach ($users as [$name, $email, $role, $headline, $avatar, $offset]) {
    $stmt->execute([
        $name,
        $email,
        $password,
        $role,
        $headline,
        $avatar,
        date('Y-m-d H:i:s', strtotime($offset)),
    ]);
}

$uids = [];
foreach ($pdo->query('SELECT id, email FROM users') as $row) {
    $uids[$row['email']] = (int) $row['id'];
}

/* ------------------------------------------------------------------ задания */

$tasks = [
    [
        'customer' => 'customer@demo.ru',
        'category' => 'design',
        'title' => 'Обложка и вёрстка книги о городской архитектуре',
        'description' => "Нужно собрать обложку и внутренний блок для книги объёмом 180 страниц.\n\n"
            . "Материалы: рукопись в Word, 40 фотографий в высоком разрешении, пожелания автора по настроению.\n"
            . "Обложка — твёрдый переплёт, формат 165×235 мм. Блок — текстовый, с вклейкой фотографий.\n\n"
            . "Важно: аккуратная типографика, работа с сеткой, без стоковых иллюстраций.",
        'result' => 'PDF для печати (CMYK, 3 мм вылеты) и исходник в InDesign. Две итерации правок.',
        'budget' => 225000,
        'days' => 18,
        'status' => 'open',
        'offset' => '-2 days',
    ],
    [
        'customer' => 'orlov@demo.ru',
        'category' => 'dev',
        'title' => 'Лендинг для мастерской мебели на чистом HTML/CSS',
        'description' => "Мастерская делает мебель на заказ. Нужен одностраничный сайт: первый экран, каталог из 6 моделей, "
            . "блок о производстве, форма заявки.\n\n"
            . "Дизайн-макет есть в Figma, но можно предложить свои правки по сетке и типографике.\n"
            . "Сайт должен корректно выглядеть на телефоне и открываться без сборщиков.",
        'result' => 'Готовые HTML/CSS/JS файлы, адаптив от 360 до 1440 px, форма с валидацией.',
        'budget' => 160000,
        'days' => 12,
        'status' => 'open',
        'offset' => '-4 days',
    ],
    [
        'customer' => 'customer@demo.ru',
        'category' => 'text',
        'title' => 'Серия статей о книгах для блога издательства',
        'description' => "Ищем автора на 5 текстов объёмом 6–8 тысяч знаков.\n\n"
            . "Темы: как читать нон-фикшн, зачем нужны сноски, что происходит с книгой после редактуры, "
            . "как выбрать перевод, зачем издательству корректор.\n\n"
            . "Тон — спокойный, без канцелярита и без «в современном мире». Обязательна вычитка и фактчекинг.",
        'result' => '5 текстов в Google Docs, заголовки и подзаголовки, 2–3 источника на статью.',
        'budget' => 90000,
        'days' => 14,
        'status' => 'open',
        'offset' => '-1 days',
    ],
    [
        'customer' => 'darya@demo.ru',
        'category' => 'marketing',
        'title' => 'Настройка гео-рекламы для кофейни в центре',
        'description' => "Открываем вторую точку. Нужно настроить рекламу в радиусе 1,5 км: "
            . "поиск, карты, соцсети.\n\n"
            . "Бюджет на рекламу 200 000 ₸ в месяц, срок теста — 3 недели. Нужны понятные отчёты раз в неделю "
            . "и связка с метрикой по звонкам и переходам в маршрут.",
        'result' => 'Настроенные кампании, доступ к кабинету, отчёт с ценой обращения и рекомендациями.',
        'budget' => 125000,
        'days' => 10,
        'status' => 'open',
        'offset' => '-6 days',
    ],
    [
        'customer' => 'orlov@demo.ru',
        'category' => 'video',
        'title' => 'Съёмка и монтаж видео о производстве мебели',
        'description' => "Нужен ролик на 90 секунд для сайта и соцсетей: как рождается стол — от доски до готовой вещи.\n\n"
            . "Съёмка в цеху, один съёмочный день. Свет частично есть, нужен свой. "
            . "Локация в Москве, производство в 20 минутах от метро.",
        'result' => 'Готовый ролик 90 секунд (16:9 и 9:16), цветокоррекция, титры, музыка с лицензией.',
        'budget' => 300000,
        'days' => 21,
        'status' => 'open',
        'offset' => '-8 days',
    ],
    [
        'customer' => 'darya@demo.ru',
        'category' => 'design',
        'title' => 'Меню и навигация для кофейни: вывеска, таблички, стаканы',
        'description' => "Нужна простая и понятная система: меню на стену, навигация по залу, оформление стаканов.\n\n"
            . "Есть логотип и два цвета. Хочется тёплый минимализм без кофейных зёрен и надписей «coffee».\n"
            . "Печать в местной типографии, поэтому нужны файлы с вылетами.",
        'result' => 'Меню А1, три таблички, макет стакана. PDF + исходники.',
        'budget' => 110000,
        'days' => 9,
        'status' => 'open',
        'offset' => '-3 days',
    ],
    [
        'customer' => 'orlov@demo.ru',
        'category' => 'dev',
        'title' => 'Телеграм-бот для приёма заявок на замер',
        'description' => "Клиенты пишут в телеграм, заявки теряются. Нужен бот: собирает имя, телефон, адрес, "
            . "тип изделия, складывает в таблицу и присылает уведомление менеджеру.",
        'result' => 'Бот на Python, инструкция по запуску, таблица Google Sheets, уведомления в чат.',
        'budget' => 135000,
        'days' => 11,
        'status' => 'in_progress',
        'freelancer' => 'freelancer@demo.ru',
        'offset' => '-12 days',
        'response' => [
            'freelancer' => 'freelancer@demo.ru',
            'message' => "Сделаю на Python + aiogram. Заявки буду писать в Google Sheets через сервисный аккаунт, "
                . "уведомления — в отдельный чат с менеджером. Настрою подсказки на каждом шаге, "
                . "чтобы человек не бросал ввод. Через неделю покажу рабочую версию, ещё 3 дня — правки.",
            'price' => 130000,
            'days' => 9,
            'offset' => '-11 days',
        ],
    ],
    [
        'customer' => 'customer@demo.ru',
        'category' => 'text',
        'title' => 'Корректура и редактура сборника рассказов',
        'description' => "Сборник из 12 рассказов, 240 тысяч знаков. Нужна редактура и корректура, "
            . "единый стиль оформления диалогов, проверка фактов и дат.",
        'result' => 'Файл с правками в режиме рецензирования и чистовой вариант.',
        'budget' => 150000,
        'days' => 20,
        'status' => 'completed',
        'freelancer' => 'artem@demo.ru',
        'offset' => '-40 days',
        'completed' => '-16 days',
        'response' => [
            'freelancer' => 'artem@demo.ru',
            'message' => "Возьмусь. Работаю в два прохода: сначала структура и логика, потом язык и пунктуация. "
                . "Соберу отдельный список спорных мест, чтобы автор решил сам, а не правил за него.",
            'price' => 150000,
            'days' => 20,
            'offset' => '-38 days',
        ],
    ],
    [
        'customer' => 'darya@demo.ru',
        'category' => 'marketing',
        'title' => 'Ведение соцсетей кофейни: контент-план на месяц',
        'description' => "Нужен контент-план и 12 постов на месяц: фото, тексты, сторис.\n\n"
            . "Тон — тёплый, без «дорогие друзья». Публикации три раза в неделю.",
        'result' => 'Контент-план в таблице, 12 готовых постов, 8 идей для сторис.',
        'budget' => 100000,
        'days' => 7,
        'status' => 'completed',
        'freelancer' => 'polina@demo.ru',
        'offset' => '-26 days',
        'completed' => '-5 days',
        'response' => [
            'freelancer' => 'polina@demo.ru',
            'message' => "Соберу план вокруг людей, а не продукта: бариста, постоянные гости, утренние ритуалы. "
                . "К каждому посту — готовый визуал в вашей палитре.",
            'price' => 95000,
            'days' => 7,
            'offset' => '-25 days',
        ],
    ],
    [
        'customer' => 'orlov@demo.ru',
        'category' => 'engineering',
        'title' => 'Чертёж и расчёт стеллажа под нестандартную нишу',
        'description' => "Ниша 2100×1400×420 мм, нужен стеллаж из берёзовой фанеры под книги и винил.\n\n"
            . "Нужен рабочий чертёж с раскроем, крепежом и допусками, чтобы отдать на производство.",
        'result' => 'PDF-чертёж с размерами, карта раскроя, список фурнитуры.',
        'budget' => 70000,
        'days' => 6,
        'status' => 'open',
        'offset' => '-5 days',
    ],
];

$insertTask = $pdo->prepare(
    'INSERT INTO tasks (customer_id, category_id, freelancer_id, title, description, expected_result,
                        budget, deadline, status, created_at, updated_at, started_at, completed_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$insertResponse = $pdo->prepare(
    'INSERT INTO responses (task_id, freelancer_id, message, price, days, status, created_at)
     VALUES (?, ?, ?, ?, ?, ?, ?)'
);

foreach ($tasks as $task) {
    $created = date('Y-m-d H:i:s', strtotime($task['offset']));
    $deadline = date('Y-m-d', strtotime($task['offset'] . ' +' . $task['days'] . ' days'));
    $freelancerId = isset($task['freelancer']) ? $uids[$task['freelancer']] : null;
    $startedAt = $task['status'] !== 'open' ? date('Y-m-d H:i:s', strtotime($created . ' +1 day')) : null;
    $completedAt = isset($task['completed']) ? date('Y-m-d H:i:s', strtotime($task['completed'])) : null;

    $insertTask->execute([
        $uids[$task['customer']],
        $catIds[$task['category']],
        $freelancerId,
        $task['title'],
        $task['description'],
        $task['result'],
        $task['budget'],
        $deadline,
        $task['status'],
        $created,
        $created,
        $startedAt,
        $completedAt,
    ]);

    $taskId = (int) $pdo->lastInsertId();

    if (isset($task['response'])) {
        $response = $task['response'];
        $insertResponse->execute([
            $taskId,
            $uids[$response['freelancer']],
            $response['message'],
            $response['price'],
            $response['days'],
            'accepted',
            date('Y-m-d H:i:s', strtotime($response['offset'])),
        ]);
    }
}

/* ------------------------------------------- отклики на открытые задания */

$openTaskIds = [];
foreach ($pdo->query("SELECT id, title FROM tasks WHERE status = 'open' ORDER BY id") as $row) {
    $openTaskIds[$row['title']] = (int) $row['id'];
}

$extraResponses = [
    [
        'task' => 'Обложка и вёрстка книги о городской архитектуре',
        'freelancer' => 'polina@demo.ru',
        'message' => "Здравствуйте! Веду книжные проекты пять лет, последняя книга — сборник эссе о Москве. "
            . "Предлагаю сдержанную обложку: крупная типографика, один акцентный цвет, фотография на вклейке. "
            . "Покажу два направления через три дня.",
        'price' => 220000,
        'days' => 16,
        'offset' => '-1 days',
    ],
    [
        'task' => 'Лендинг для мастерской мебели на чистом HTML/CSS',
        'freelancer' => 'freelancer@demo.ru',
        'message' => "Соберу без сборщиков и библиотек: семантическая разметка, CSS-переменные, "
            . "адаптив на grid. Форму сделаю с валидацией на клиенте и запасным вариантом на почту. "
            . "Макет из Figma перенесу один в один, спорные места покажу списком.",
        'price' => 150000,
        'days' => 10,
        'offset' => '-3 days',
    ],
    [
        'task' => 'Серия статей о книгах для блога издательства',
        'freelancer' => 'artem@demo.ru',
        'message' => "Могу взять все пять текстов. Пишу о книгах и издательских процессах, "
            . "есть публикации в «Горьком» и на Полке. Каждую статью сдаю с источниками и списком вопросов к редактору.",
        'price' => 90000,
        'days' => 12,
        'offset' => '-1 days',
    ],
    [
        'task' => 'Настройка гео-рекламы для кофейни в центре',
        'freelancer' => 'polina@demo.ru',
        'message' => "Работала с локальным бизнесом: три кофейни и две пекарни. Настрою поиск, карты и соцсети, "
            . "свяжу звонки с метрикой. Первый отчёт через неделю после запуска.",
        'price' => 120000,
        'days' => 9,
        'offset' => '-5 days',
    ],
];

foreach ($extraResponses as $response) {
    $taskId = $openTaskIds[$response['task']] ?? null;
    if (!$taskId) {
        continue;
    }
    $insertResponse->execute([
        $taskId,
        $uids[$response['freelancer']],
        $response['message'],
        $response['price'],
        $response['days'],
        'pending',
        date('Y-m-d H:i:s', strtotime($response['offset'])),
    ]);
}

$counts = [
    'users' => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'tasks' => (int) $pdo->query('SELECT COUNT(*) FROM tasks')->fetchColumn(),
    'responses' => (int) $pdo->query('SELECT COUNT(*) FROM responses')->fetchColumn(),
];

echo "База `{$cfg['name']}` готова.\n";
echo "Пользователей: {$counts['users']}, заданий: {$counts['tasks']}, откликов: {$counts['responses']}.\n\n";
echo "Демо-доступы (пароль demo1234):\n";
echo "  заказчик    customer@demo.ru\n";
echo "  исполнитель freelancer@demo.ru\n";
