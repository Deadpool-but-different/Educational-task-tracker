-- Тестовые данные проекта «Учебный трекер задач»
-- СУБД: MySQL. Сначала выполните database.sql.
USE study_tracker;

-- Добавление четырёх вымышленных пользователей с ролью student.
INSERT INTO users (name, email, password_hash, role_id)
SELECT t.name, t.email,
       '$2y$12$KYsb0dUqu6uoEbOvNXgPnur6G11ywV4mQeZn0PZvTVzTzBKSqDg92',
       r.id
FROM (
    SELECT 'Анна Смирнова' AS name, 'anna.test@example.com' AS email
    UNION ALL SELECT 'Илья Кузнецов', 'ilya.test@example.com'
    UNION ALL SELECT 'Мария Волкова', 'maria.test@example.com'
    UNION ALL SELECT 'Дмитрий Соколов', 'dmitry.test@example.com'
) AS t
INNER JOIN roles r ON r.name = 'student'
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Добавление 20 задач. Связи определяются по email и названиям справочников.
INSERT INTO notes (user_id, title, content, due_date, category_id, status_id)
SELECT u.id, t.title, t.content, t.due_date, c.id, s.id
FROM (
    SELECT 'anna.test@example.com' AS email, 'Подготовить конспект по базам данных' AS title,
           'Повторить основные понятия реляционных баз данных.' AS content,
           '2027-01-15' AS due_date, 'Учёба' AS category_name, 'Запланировано' AS status_name
    UNION ALL SELECT 'anna.test@example.com', 'Выполнить практическую работу по SQL',
           'Создать запросы для выборки и изменения данных.', '2027-01-18', 'Учёба', 'В процессе'
    UNION ALL SELECT 'anna.test@example.com', 'Подготовить презентацию',
           'Составить презентацию по теме учебного проекта.', '2027-01-20', 'Учёба', 'Выполнено'
    UNION ALL SELECT 'anna.test@example.com', 'Купить канцелярию',
           'Подготовить необходимые принадлежности для занятий.', '2027-01-12', 'Личное', 'Запланировано'
    UNION ALL SELECT 'anna.test@example.com', 'Доработать учебный трекер',
           'Проверить формы создания и редактирования задач.', '2027-01-25', 'Проекты', 'В процессе'
    UNION ALL SELECT 'ilya.test@example.com', 'Изучить основы PHP',
           'Повторить работу с массивами и функциями.', '2027-01-16', 'Учёба', 'Выполнено'
    UNION ALL SELECT 'ilya.test@example.com', 'Разобрать PDO',
           'Изучить подготовленные выражения и обработку исключений.', '2027-01-22', 'Учёба', 'В процессе'
    UNION ALL SELECT 'ilya.test@example.com', 'Обновить портфолио',
           'Добавить описание выполненных учебных проектов.', '2027-01-28', 'Проекты', 'Запланировано'
    UNION ALL SELECT 'ilya.test@example.com', 'Записаться в библиотеку',
           'Оформить читательский билет.', '2027-01-14', 'Личное', 'Выполнено'
    UNION ALL SELECT 'ilya.test@example.com', 'Проверить документацию',
           'Собрать ссылки на документацию используемых технологий.', '2027-01-30', 'Другое', 'Запланировано'
    UNION ALL SELECT 'maria.test@example.com', 'Подготовить отчёт',
           'Оформить результаты практической работы.', '2027-01-17', 'Учёба', 'В процессе'
    UNION ALL SELECT 'maria.test@example.com', 'Повторить JavaScript',
           'Повторить обработчики событий и работу с DOM.', '2027-01-21', 'Учёба', 'Запланировано'
    UNION ALL SELECT 'maria.test@example.com', 'Создать макет страницы',
           'Подготовить макет интерфейса личного кабинета.', '2027-01-26', 'Проекты', 'Выполнено'
    UNION ALL SELECT 'maria.test@example.com', 'Запланировать неделю',
           'Составить список личных дел на следующую неделю.', '2027-01-13', 'Личное', 'Запланировано'
    UNION ALL SELECT 'maria.test@example.com', 'Систематизировать файлы',
           'Разобрать материалы и документы проекта.', '2027-01-29', 'Другое', 'В процессе'
    UNION ALL SELECT 'dmitry.test@example.com', 'Изучить внешние ключи',
           'Разобрать правила ссылочной целостности.', '2027-01-19', 'Учёба', 'Выполнено'
    UNION ALL SELECT 'dmitry.test@example.com', 'Составить SQL-запросы',
           'Подготовить примеры JOIN и группировки.', '2027-01-23', 'Учёба', 'В процессе'
    UNION ALL SELECT 'dmitry.test@example.com', 'Исправить ошибки интерфейса',
           'Проверить отображение элементов на разных разрешениях.', '2027-01-27', 'Проекты', 'Запланировано'
    UNION ALL SELECT 'dmitry.test@example.com', 'Подготовить резервные копии',
           'Сохранить копии важных файлов проекта.', '2027-01-11', 'Другое', 'Выполнено'
    UNION ALL SELECT 'dmitry.test@example.com', 'Составить план занятий',
           'Распределить учебные задачи по срокам.', '2027-02-01', 'Личное', 'Запланировано'
) AS t
INNER JOIN users u ON u.email = t.email
INNER JOIN categories c ON c.name = t.category_name
INNER JOIN statuses s ON s.name = t.status_name;

-- Контроль количества тестовых записей.
SELECT COUNT(*) AS test_users
FROM users
WHERE email IN ('anna.test@example.com', 'ilya.test@example.com',
                'maria.test@example.com', 'dmitry.test@example.com');

SELECT COUNT(*) AS test_tasks
FROM notes n
INNER JOIN users u ON u.id = n.user_id
WHERE u.email IN ('anna.test@example.com', 'ilya.test@example.com',
                  'maria.test@example.com', 'dmitry.test@example.com');

-- Просмотр задач и проверка корректности связей.
SELECT n.id, u.name AS user_name, n.title,
       c.name AS category, s.name AS status, n.due_date
FROM notes n
INNER JOIN users u ON u.id = n.user_id
INNER JOIN categories c ON c.id = n.category_id
INNER JOIN statuses s ON s.id = n.status_id
WHERE u.email IN ('anna.test@example.com', 'ilya.test@example.com',
                  'maria.test@example.com', 'dmitry.test@example.com')
ORDER BY u.name, n.id;

-- ПРОВЕРКИ ОГРАНИЧЕНИЙ. Выполнять отдельно, по одной команде.
-- Следующие три запроса намеренно должны завершиться ошибкой.

-- 1. Неверный внешний ключ (несуществующая категория):
-- INSERT INTO notes (user_id, title, content, due_date, category_id, status_id)
-- VALUES (1, 'Тест неверного FK', 'Проверка внешнего ключа',
--         '2027-02-10', 999999, 1);

-- 2. Дублирование уникального email:
-- INSERT INTO users (name, email, password_hash, role_id)
-- SELECT 'Дубликат', 'anna.test@example.com',
--        '$2y$12$KYsb0dUqu6uoEbOvNXgPnur6G11ywV4mQeZn0PZvTVzTzBKSqDg92', id
-- FROM roles WHERE name = 'student';

-- 3. Нарушение ON DELETE RESTRICT: категория используется задачами.
-- DELETE FROM categories WHERE name = 'Учёба';

-- 4. Допустимая запись: этот запрос должен выполниться успешно.
-- INSERT INTO notes (user_id, title, content, due_date, category_id, status_id)
-- SELECT u.id, 'Проверка корректной записи',
--        'Контрольное добавление задачи с существующими связями.',
--        '2027-02-15', c.id, s.id
-- FROM users u
-- INNER JOIN categories c ON c.name = 'Учёба'
-- INNER JOIN statuses s ON s.name = 'Запланировано'
-- WHERE u.email = 'anna.test@example.com'
-- LIMIT 1;
