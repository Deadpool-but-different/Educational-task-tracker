/* ==========================================
СОЗДАНИЕ БАЗЫ ДАННЫХ
========================================== */
CREATE DATABASE IF NOT EXISTS study_tracker CHARACTER
SET
    utf8mb4 COLLATE utf8mb4_unicode_ci;

USE study_tracker;

/* ==========================================
СОЗДАНИЕ ТАБЛИЦЫ РОЛЕЙ
========================================== */
CREATE TABLE
    IF NOT EXISTS roles (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) NOT NULL UNIQUE
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

/* ==========================================
СОЗДАНИЕ ТАБЛИЦЫ ПОЛЬЗОВАТЕЛЕЙ
========================================== */
CREATE TABLE
    IF NOT EXISTS users (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(254) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role_id INT UNSIGNED NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_users_role_id (role_id),
        CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE RESTRICT
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

/* ==========================================
СОЗДАНИЕ ТАБЛИЦЫ КАТЕГОРИЙ
========================================== */
CREATE TABLE
    IF NOT EXISTS categories (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) NOT NULL UNIQUE
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

/* ==========================================
СОЗДАНИЕ ТАБЛИЦЫ СТАТУСОВ
========================================== */
CREATE TABLE
    IF NOT EXISTS statuses (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) NOT NULL UNIQUE
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

/* ==========================================
СОЗДАНИЕ ТАБЛИЦЫ ЗАДАЧ
========================================== */
CREATE TABLE
    IF NOT EXISTS notes (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        title VARCHAR(150) NOT NULL,
        content TEXT,
        due_date DATE NULL,
        category_id INT UNSIGNED NOT NULL,
        status_id INT UNSIGNED NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_notes_user_id (user_id),
        INDEX idx_notes_category_id (category_id),
        INDEX idx_notes_status_id (status_id),
        INDEX idx_notes_due_date (due_date),
        CONSTRAINT fk_notes_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
        CONSTRAINT fk_notes_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE RESTRICT,
        CONSTRAINT fk_notes_status FOREIGN KEY (status_id) REFERENCES statuses (id) ON DELETE RESTRICT
    ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

/* ==========================================
ДОБАВЛЕНИЕ РОЛЕЙ
========================================== */
INSERT INTO
    roles (id, name)
VALUES
    (1, 'student'),
    (2, 'admin') ON DUPLICATE KEY
UPDATE name =
VALUES
    (name);

/* ==========================================
ДОБАВЛЕНИЕ КАТЕГОРИЙ
========================================== */
INSERT INTO
    categories (id, name)
VALUES
    (1, 'Учёба'),
    (2, 'Личное'),
    (3, 'Проекты'),
    (4, 'Другое') ON DUPLICATE KEY
UPDATE name =
VALUES
    (name);

/* ==========================================
ДОБАВЛЕНИЕ СТАТУСОВ
========================================== */
INSERT INTO
    statuses (id, name)
VALUES
    (1, 'Запланировано'),
    (2, 'В процессе'),
    (3, 'Выполнено') ON DUPLICATE KEY
UPDATE name =
VALUES
    (name);

/* ==========================================
ДОБАВЛЕНИЕ ТЕСТОВЫХ ПОЛЬЗОВАТЕЛЕЙ
========================================== */
INSERT INTO
    users (id, name, email, password_hash, role_id)
VALUES
    (
        1,
        'Администратор',
        'admin@mail.com',
        '$2y$12$KYsb0dUqu6uoEbOvNXgPnur6G11ywV4mQeZn0PZvTVzTzBKSqDg92',
        2
    ),
    (
        2,
        'Тестовый пользователь',
        'student@mail.com',
        '$2y$12$KYsb0dUqu6uoEbOvNXgPnur6G11ywV4mQeZn0PZvTVzTzBKSqDg92',
        1
    ) ON DUPLICATE KEY
UPDATE name =
VALUES
    (name),
    role_id =
VALUES
    (role_id);