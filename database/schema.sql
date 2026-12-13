-- ---------------------------------------------------------------------------
-- Фриланс-биржа «Подряд»
-- Схема базы данных MySQL 8 / MariaDB 10.4+
-- ---------------------------------------------------------------------------

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS task_drafts;
DROP TABLE IF EXISTS favorites;
DROP TABLE IF EXISTS responses;
DROP TABLE IF EXISTS tasks;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- Пользователи. Роль выбирается один раз при регистрации.
CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name          VARCHAR(120) NOT NULL,
    email         VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('customer', 'freelancer') NOT NULL,
    headline      VARCHAR(160) NULL,          -- специализация исполнителя
    avatar        VARCHAR(190) NULL,          -- путь к фото в assets/img/people
    created_at    DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_users_email (email),
    KEY idx_users_role (role)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Категории каталога.
CREATE TABLE categories (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug       VARCHAR(60) NOT NULL,
    name       VARCHAR(80) NOT NULL,
    description VARCHAR(200) NULL,
    sort_order INT NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uk_categories_slug (slug)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Задания заказчиков.
CREATE TABLE tasks (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id   INT UNSIGNED NOT NULL,
    category_id   INT UNSIGNED NOT NULL,
    freelancer_id INT UNSIGNED NULL,           -- выбранный исполнитель
    title         VARCHAR(160) NOT NULL,
    description   TEXT NOT NULL,
    expected_result TEXT NOT NULL,
    budget        DECIMAL(10, 2) NOT NULL,
    deadline      DATE NOT NULL,
    status        ENUM('open', 'in_progress', 'completed') NOT NULL DEFAULT 'open',
    created_at    DATETIME NOT NULL,
    updated_at    DATETIME NOT NULL,
    started_at    DATETIME NULL,
    completed_at  DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_tasks_status_category (status, category_id),
    KEY idx_tasks_customer (customer_id),
    KEY idx_tasks_freelancer (freelancer_id),
    CONSTRAINT fk_tasks_customer FOREIGN KEY (customer_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_tasks_freelancer FOREIGN KEY (freelancer_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_tasks_category FOREIGN KEY (category_id) REFERENCES categories (id),
    CONSTRAINT chk_tasks_budget CHECK (budget >= 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Отклики исполнителей.
CREATE TABLE responses (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    task_id       INT UNSIGNED NOT NULL,
    freelancer_id INT UNSIGNED NOT NULL,
    message       TEXT NOT NULL,
    price         DECIMAL(10, 2) NOT NULL,
    days          SMALLINT UNSIGNED NOT NULL,
    status        ENUM('pending', 'accepted', 'rejected') NOT NULL DEFAULT 'pending',
    created_at    DATETIME NOT NULL,
    PRIMARY KEY (id),
    -- Один исполнитель — один отклик на задание.
    UNIQUE KEY uk_responses_task_freelancer (task_id, freelancer_id),
    KEY idx_responses_freelancer (freelancer_id),
    CONSTRAINT fk_responses_task FOREIGN KEY (task_id) REFERENCES tasks (id) ON DELETE CASCADE,
    CONSTRAINT fk_responses_freelancer FOREIGN KEY (freelancer_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT chk_responses_price CHECK (price >= 0),
    CONSTRAINT chk_responses_days CHECK (days > 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
