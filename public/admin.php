<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/init.php';

// Проверка авторизации
if (!isset($_SESSION['user']['id'])) {
    header('Location: ./login.php');
    exit;
}

// Доступ только для администратора
if (($_SESSION['user']['role'] ?? '') !== 'admin') {
    header('Location: ./main.php');
    exit;
}

$pdo = require __DIR__ . '/../config/database.php';

// Получение категорий из базы данных
$stmt = $pdo->query(
    'SELECT id, name FROM categories ORDER BY id'
);

$categories = $stmt->fetchAll();

// Общая статистика пользователей
$stmt = $pdo->query(
    'SELECT COUNT(*) FROM users'
);

$totalUsers = (int) $stmt->fetchColumn();

// Общее количество задач
$stmt = $pdo->query(
    'SELECT COUNT(*) FROM notes'
);

$totalTasks = (int) $stmt->fetchColumn();

// Количество задач по категориям
$stmt = $pdo->query(
    'SELECT
        categories.name,
        COUNT(notes.id) AS total
     FROM categories
     LEFT JOIN notes
        ON notes.category_id = categories.id
     GROUP BY categories.id, categories.name
     ORDER BY categories.id'
);

$categoryStats = [];

foreach ($stmt->fetchAll() as $row) {
    $categoryStats[$row['name']] = (int) $row['total'];
}

// Список пользователей и их статистика
$stmt = $pdo->query(
    "SELECT
        u.id,
        u.name,
        u.email,
        u.created_at,
        r.name AS role,

        COUNT(n.id) AS total_tasks,

        SUM(CASE WHEN c.name = 'Учёба' THEN 1 ELSE 0 END) AS study_tasks,
        SUM(CASE WHEN c.name = 'Личное' THEN 1 ELSE 0 END) AS personal_tasks,
        SUM(CASE WHEN c.name = 'Проекты' THEN 1 ELSE 0 END) AS project_tasks,
        SUM(CASE WHEN c.name = 'Другое' THEN 1 ELSE 0 END) AS other_tasks,

        SUM(CASE WHEN s.name = 'Выполнено' THEN 1 ELSE 0 END) AS completed_tasks,
        SUM(CASE WHEN s.name = 'В процессе' THEN 1 ELSE 0 END) AS progress_tasks,
        SUM(CASE WHEN s.name = 'Запланировано' THEN 1 ELSE 0 END) AS planned_tasks

     FROM users u

     INNER JOIN roles r
        ON u.role_id = r.id

     LEFT JOIN notes n
        ON n.user_id = u.id

     LEFT JOIN categories c
        ON n.category_id = c.id

     LEFT JOIN statuses s
        ON n.status_id = s.id

     GROUP BY u.id, u.name, u.email, u.created_at, r.name
     ORDER BY u.created_at DESC"
);

$users = $stmt->fetchAll();

// Общее количество выполненных задач
$completedTotal = 0;

foreach ($users as $user) {
    $completedTotal += (int) $user['completed_tasks'];
}

$pageTitle = 'Панель управления';
$activePage = 'admin';

require_once __DIR__ . '/../includes/header.php';

?>

<main class="admin-page">

    <div class="admin-heading">
        <div>
            <h1>Панель управления</h1>
            <p>Общая информация о пользователях и задачах системы.</p>
        </div>
    </div>

    <!-- Общая статистика -->
    <section class="admin-statistics">

        <article class="admin-stat-card">
            <div class="admin-stat-icon">👥</div>
            <div>
                <span>Пользователи</span>
                <strong><?= $totalUsers ?></strong>
            </div>
        </article>

        <article class="admin-stat-card">
            <div class="admin-stat-icon">📋</div>
            <div>
                <span>Всего задач</span>
                <strong><?= $totalTasks ?></strong>
            </div>
        </article>

        <article class="admin-stat-card">
            <div class="admin-stat-icon">✓</div>
            <div>
                <span>Выполнено задач</span>
                <strong><?= $completedTotal ?></strong>
            </div>
        </article>

    </section>

    <!-- Статистика по категориям -->
    <section class="admin-section">

        <div class="admin-section-heading">
            <h2>Задачи по категориям</h2>
            <p>Распределение всех задач пользователей.</p>
        </div>

        <div class="admin-category-grid">

            <?php foreach ($categories as $category): ?>

                <article class="admin-category-card">

                    <span><?= e($category['name']) ?></span>

                    <strong>
                        <?= $categoryStats[$category['name']] ?? 0 ?>
                    </strong>

                    <span class="admin-category-description">
                        <?php
                        $count = $categoryStats[$category['name']] ?? 0;

                        echo $count === 1 ? 'задача' : (
                            $count >= 2 && $count <= 4
                            ? 'задачи'
                            : 'задач'
                        );
                        ?>
                    </span>

                </article>

            <?php endforeach; ?>

        </div>

    </section>

    <!-- Список пользователей -->
    <section class="admin-section">

        <div class="admin-section-heading">
            <h2>Пользователи</h2>
            <p>Список зарегистрированных пользователей и их активность.</p>
        </div>

        <?php if (empty($users)): ?>

            <div class="admin-empty">
                Пользователи пока не зарегистрированы.
            </div>

        <?php else: ?>

            <div class="admin-table-wrapper">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th>Пользователь</th>
                            <th>Дата регистрации</th>
                            <th>Всего задач</th>
                            <th>Учёба</th>
                            <th>Личное</th>
                            <th>Проекты</th>
                            <th>Другое</th>
                            <th>Выполнено</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($users as $user): ?>

                            <tr>
                                <td>
                                    <div class="admin-user">
                                        <strong><?= e($user['name']) ?></strong>
                                        <span><?= e($user['email']) ?></span>
                                    </div>
                                </td>

                                <td>
                                    <?= date('d.m.Y', strtotime($user['created_at'])) ?>
                                </td>

                                <td>
                                    <strong><?= (int) $user['total_tasks'] ?></strong>
                                </td>

                                <td><?= (int) $user['study_tasks'] ?></td>
                                <td><?= (int) $user['personal_tasks'] ?></td>
                                <td><?= (int) $user['project_tasks'] ?></td>
                                <td><?= (int) $user['other_tasks'] ?></td>

                                <td>
                                    <span class="admin-completed">
                                        <?= (int) $user['completed_tasks'] ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>