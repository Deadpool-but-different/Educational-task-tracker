<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/init.php';

// Проверка авторизации
if (
    !isset($_SESSION['user']['id']) ||
    !in_array($_SESSION['user']['role'] ?? '', ['student', 'admin'], true)
) {
    header('Location: ./login.php');
    exit;
}

$pdo = require __DIR__ . '/../config/database.php';

$userId = (int) $_SESSION['user']['id'];

// Получение категорий и статусов из справочников
$categoriesStmt = $pdo->query(
    'SELECT id, name FROM categories ORDER BY id'
);
$categories = $categoriesStmt->fetchAll();

$statusesStmt = $pdo->query(
    'SELECT id, name FROM statuses ORDER BY id'
);
$statuses = $statusesStmt->fetchAll();

// Массивы для проверки существования ID
$categoryIds = array_column($categories, 'name', 'id');
$statusIds = array_column($statuses, 'name', 'id');

// Значения по умолчанию
$defaultCategoryId = 0;
$defaultStatusId = 0;

foreach ($categories as $category) {
    // Поддерживаем оба написания: «Учёба» и «Учеба».
    $categoryName = mb_strtolower(str_replace('ё', 'е', trim($category['name'])));

    if ($categoryName === 'учеба') {
        $defaultCategoryId = (int) $category['id'];
        break;
    }
}

foreach ($statuses as $status) {
    if ($status['name'] === 'Запланировано') {
        $defaultStatusId = (int) $status['id'];
        break;
    }
}

// CSRF-токен
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

// Сообщения после перенаправления
$errors = $_SESSION['tasks_flash_errors'] ?? [];
$success = $_SESSION['tasks_flash_success'] ?? '';

unset(
    $_SESSION['tasks_flash_errors'],
    $_SESSION['tasks_flash_success']
);

// Обработка форм
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];

    $token = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($csrfToken, $token)
    ) {
        $errors[] = 'Ошибка проверки безопасности. Обновите страницу и попробуйте снова.';
    } elseif (!is_string($action)) {
        $errors[] = 'Некорректный запрос.';
    } else {
        try {
            // Создание и редактирование задачи
            if ($action === 'create' || $action === 'update') {
                $title = is_string($_POST['title'] ?? null)
                    ? trim($_POST['title'])
                    : '';

                $description = is_string($_POST['description'] ?? null)
                    ? trim($_POST['description'])
                    : '';

                $dueDate = is_string($_POST['due_date'] ?? null)
                    ? trim($_POST['due_date'])
                    : '';

                $statusId = filter_var(
                    $_POST['status'] ?? null,
                    FILTER_VALIDATE_INT
                );

                $categoryId = filter_var(
                    $_POST['category'] ?? null,
                    FILTER_VALIDATE_INT
                );

                if ($title === '' || mb_strlen($title) > 150) {
                    $errors[] = 'Название задачи обязательно и не должно превышать 150 символов.';
                }

                $dateObject = DateTime::createFromFormat('!Y-m-d', $dueDate);

                if (
                    $dueDate === '' ||
                    !$dateObject ||
                    $dateObject->format('Y-m-d') !== $dueDate
                ) {
                    $errors[] = 'Укажите корректный срок выполнения.';
                }

                if (!$statusId || !isset($statusIds[$statusId])) {
                    $errors[] = 'Выбран некорректный статус задачи.';
                }

                if (!$categoryId || !isset($categoryIds[$categoryId])) {
                    $errors[] = 'Выберите корректную категорию задачи.';
                }

                if (empty($errors)) {
                    if ($action === 'create') {
                        $stmt = $pdo->prepare(
                            'INSERT INTO notes
                            (user_id, title, content, due_date, category_id, status_id)
                            VALUES
                            (:user_id, :title, :content, :due_date, :category_id, :status_id)'
                        );

                        $stmt->execute([
                            'user_id' => $userId,
                            'title' => $title,
                            'content' => $description,
                            'due_date' => $dueDate,
                            'category_id' => $categoryId,
                            'status_id' => $statusId
                        ]);

                        $_SESSION['tasks_flash_success'] = 'Задача успешно создана.';
                    } else {
                        $taskId = filter_var(
                            $_POST['task_id'] ?? null,
                            FILTER_VALIDATE_INT
                        );

                        if (!$taskId || $taskId < 1) {
                            $errors[] = 'Задача не найдена.';
                        } else {
                            $stmt = $pdo->prepare(
                                'UPDATE notes
                                SET title = :title,
                                    content = :content,
                                    due_date = :due_date,
                                    category_id = :category_id,
                                    status_id = :status_id
                                WHERE id = :id AND user_id = :user_id'
                            );

                            $stmt->execute([
                                'title' => $title,
                                'content' => $description,
                                'due_date' => $dueDate,
                                'category_id' => $categoryId,
                                'status_id' => $statusId,
                                'id' => $taskId,
                                'user_id' => $userId
                            ]);

                            if ($stmt->rowCount() > 0) {
                                $_SESSION['tasks_flash_success'] = 'Изменения сохранены.';
                            } else {
                                // Проверяем существование задачи,
                                // даже если данные не изменились.
                                $check = $pdo->prepare(
                                    'SELECT id FROM notes
                                    WHERE id = ? AND user_id = ?'
                                );

                                $check->execute([$taskId, $userId]);

                                if (!$check->fetch()) {
                                    $errors[] = 'Задача не найдена.';
                                } else {
                                    $_SESSION['tasks_flash_success'] = 'Изменения сохранены.';
                                }
                            }
                        }
                    }
                }
            }

            // Изменение статуса
            elseif ($action === 'change_status') {
                $taskId = filter_var(
                    $_POST['task_id'] ?? null,
                    FILTER_VALIDATE_INT
                );

                $statusId = filter_var(
                    $_POST['status'] ?? null,
                    FILTER_VALIDATE_INT
                );

                if (!$taskId || $taskId < 1) {
                    $errors[] = 'Задача не найдена.';
                } elseif (!$statusId || !isset($statusIds[$statusId])) {
                    $errors[] = 'Некорректный статус.';
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE notes
                        SET status_id = :status_id
                        WHERE id = :id AND user_id = :user_id'
                    );

                    $stmt->execute([
                        'status_id' => $statusId,
                        'id' => $taskId,
                        'user_id' => $userId
                    ]);

                    if ($stmt->rowCount() > 0) {
                        $_SESSION['tasks_flash_success'] = 'Статус задачи обновлён.';
                    } else {
                        $check = $pdo->prepare(
                            'SELECT id FROM notes WHERE id = ? AND user_id = ?'
                        );
                        $check->execute([$taskId, $userId]);

                        if (!$check->fetch()) {
                            $errors[] = 'Задача не найдена.';
                        } else {
                            $_SESSION['tasks_flash_success'] = 'Статус задачи обновлён.';
                        }
                    }
                }
            }

            // Удаление задачи
            elseif ($action === 'delete') {
                $taskId = filter_var(
                    $_POST['task_id'] ?? null,
                    FILTER_VALIDATE_INT
                );

                if (!$taskId || $taskId < 1) {
                    $errors[] = 'Задача не найдена.';
                } else {
                    $stmt = $pdo->prepare(
                        'DELETE FROM notes
                        WHERE id = :id AND user_id = :user_id'
                    );

                    $stmt->execute([
                        'id' => $taskId,
                        'user_id' => $userId
                    ]);

                    if ($stmt->rowCount() > 0) {
                        $_SESSION['tasks_flash_success'] = 'Задача удалена.';
                    } else {
                        $errors[] = 'Задача не найдена.';
                    }
                }
            } else {
                $errors[] = 'Неизвестное действие.';
            }
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $errors[] = 'Не удалось выполнить операцию. Попробуйте ещё раз.';
        }
    }

    if (!empty($errors)) {
        $_SESSION['tasks_flash_errors'] = $errors;
    }

    header('Location: ./main.php');
    exit;
}

// Фильтрация задач по статусу (по ID)
$filterStatus = $_GET['status'] ?? '';

if ($filterStatus !== '') {
    $filterStatus = filter_var($filterStatus, FILTER_VALIDATE_INT);

    if (!$filterStatus || !isset($statusIds[$filterStatus])) {
        $filterStatus = '';
    }
} else {
    $filterStatus = '';
}

// Получение задач пользователя с названиями категорий и статусов
$sql = 'SELECT
            n.id,
            n.title,
            n.content,
            n.due_date,
            n.category_id,
            n.status_id,
            n.created_at,
            c.name AS category,
            s.name AS status
        FROM notes n
        INNER JOIN categories c ON n.category_id = c.id
        INNER JOIN statuses s ON n.status_id = s.id
        WHERE n.user_id = :user_id';

$params = ['user_id' => $userId];

if ($filterStatus !== '') {
    $sql .= ' AND n.status_id = :status_id';
    $params['status_id'] = $filterStatus;
}

$sql .= ' ORDER BY
    CASE WHEN s.name = "Выполнено" THEN 1 ELSE 0 END,
    n.due_date ASC,
    n.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

$pageTitle = 'Мои задачи';
$activePage = 'main';

require_once __DIR__ . '/../includes/header.php';

?>

<main class="tasks-page">

    <div class="tasks-heading">
        <div>
            <h1>Мои задачи</h1>
            <p>Планируйте учёбу и следите за выполнением заданий.</p>
        </div>

        <button type="button" class="btn btn-primary" id="openCreateModal">
            + Добавить задачу
        </button>
    </div>

    <?php if (!empty($success)): ?>
        <div class="tasks-message tasks-message-success">
            <?= e($success) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="tasks-message tasks-message-error">
            <?php foreach ($errors as $error): ?>
                <p><?= e((string) $error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Фильтр по статусу -->
    <section class="tasks-filter">
        <form method="GET" action="./main.php" class="filter-form">

            <label for="statusFilter">Фильтр по статусу:</label>

            <select name="status" id="statusFilter">
                <option value="">Все задачи</option>

                <?php foreach ($statuses as $status): ?>
                    <option value="<?= (int) $status['id'] ?>" <?= $filterStatus === (int) $status['id'] ? 'selected' : '' ?>>
                        <?= e($status['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn btn-secondary">
                Применить
            </button>

            <?php if ($filterStatus !== ''): ?>
                <a href="./main.php" class="filter-reset">Сбросить</a>
            <?php endif; ?>

        </form>
    </section>

    <!-- Список задач -->
    <section class="tasks-list">

        <?php if (empty($tasks)): ?>

            <div class="tasks-empty">
                <h2>Задач пока нет</h2>
                <p>Добавьте первую задачу, чтобы начать планирование.</p>
            </div>

        <?php else: ?>

            <?php foreach ($tasks as $task): ?>

                <?php
                $isOverdue =
                    $task['status'] !== 'Выполнено' &&
                    $task['due_date'] !== null &&
                    $task['due_date'] < date('Y-m-d');

                $dueDateFormatted = $task['due_date']
                    ? date('d.m.Y', strtotime($task['due_date']))
                    : 'Не указан';
                ?>

                <article class="task-card <?= $isOverdue ? 'task-overdue' : '' ?>">

                    <div class="task-card-header">

                        <div class="task-card-title">
                            <h2><?= e($task['title']) ?></h2>

                            <?php if ($isOverdue): ?>
                                <span class="overdue-label">Просрочено</span>
                            <?php endif; ?>
                        </div>

                        <span
                            class="task-status status-<?= $task['status'] === 'Выполнено' ? 'done' : ($task['status'] === 'В процессе' ? 'progress' : 'planned') ?>">
                            <?= e($task['status']) ?>
                        </span>

                    </div>

                    <!-- Категория задачи -->
                    <div class="task-category">
                        <?= e($task['category']) ?>
                    </div>

                    <?php if (!empty($task['content'])): ?>

                        <p class="task-description">
                            <?= nl2br(e($task['content'])) ?>
                        </p>

                    <?php else: ?>

                        <p class="task-description task-no-description">
                            Описание отсутствует.
                        </p>

                    <?php endif; ?>

                    <div class="task-card-footer">

                        <div class="task-due-date <?= $isOverdue ? 'due-date-overdue' : '' ?>">
                            <span>Срок выполнения:</span>
                            <strong><?= e($dueDateFormatted) ?></strong>
                        </div>

                        <div class="task-actions">

                            <!-- Изменение статуса -->
                            <form method="POST" action="./main.php" class="task-status-form">

                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="action" value="change_status">
                                <input type="hidden" name="task_id" value="<?= (int) $task['id'] ?>">

                                <select name="status" aria-label="Изменить статус задачи">
                                    <?php foreach ($statuses as $status): ?>
                                        <option value="<?= (int) $status['id'] ?>" <?= (int) $task['status_id'] === (int) $status['id'] ? 'selected' : '' ?>>
                                            <?= e($status['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <button type="submit" class="btn btn-small btn-secondary">
                                    Изменить статус
                                </button>

                            </form>

                            <!-- Редактирование -->
                            <button type="button" class="btn btn-small btn-edit edit-task-button"
                                data-id="<?= (int) $task['id'] ?>" data-title="<?= e($task['title']) ?>"
                                data-description="<?= e($task['content'] ?? '') ?>"
                                data-date="<?= e($task['due_date'] ?? '') ?>"
                                data-status-id="<?= (int) $task['status_id'] ?>"
                                data-category-id="<?= (int) $task['category_id'] ?>">
                                Редактировать
                            </button>

                            <!-- Удаление -->
                            <form method="POST" action="./main.php" class="task-delete-form">

                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="task_id" value="<?= (int) $task['id'] ?>">

                                <button type="submit" class="btn btn-small btn-danger">
                                    Удалить
                                </button>

                            </form>

                        </div>
                    </div>

                </article>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

</main>

<!-- Модальное окно создания и редактирования -->
<div class="modal-overlay" id="taskModal" aria-hidden="true">

    <div class="task-modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">

        <div class="modal-header">
            <h2 id="modalTitle">Новая задача</h2>

            <button type="button" class="modal-close" id="closeTaskModal" aria-label="Закрыть">
                &times;
            </button>
        </div>

        <form method="POST" action="./main.php" id="taskForm">

            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" id="formAction" value="create">
            <input type="hidden" name="task_id" id="taskId">

            <div class="form-group">
                <label for="taskTitle">Название задачи</label>

                <input type="text" name="title" id="taskTitle" maxlength="150"
                    placeholder="Например, подготовить практическую работу" required>
            </div>

            <div class="form-group">
                <label for="taskDescription">Описание</label>

                <textarea name="description" id="taskDescription" rows="4"
                    placeholder="Дополнительная информация о задаче..."></textarea>
            </div>

            <div class="form-group">
                <label for="taskDate">Срок выполнения</label>

                <input type="date" name="due_date" id="taskDate" required>
            </div>

            <!-- Выбор категории -->
            <div class="form-group">
                <label for="taskCategory">Категория</label>

                <select name="category" id="taskCategory" data-default-value="<?= (int) $defaultCategoryId ?>" required>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= (int) $category['id'] === $defaultCategoryId ? 'selected' : '' ?>>
                            <?= e($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="taskStatus">Статус</label>

                <select name="status" id="taskStatus" data-default-value="<?= (int) $defaultStatusId ?>" required>
                    <?php foreach ($statuses as $status): ?>
                        <option value="<?= (int) $status['id'] ?>" <?= (int) $status['id'] === $defaultStatusId ? 'selected' : '' ?>>
                            <?= e($status['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="modal-buttons">

                <button type="button" class="btn btn-secondary" id="cancelTaskModal">
                    Отмена
                </button>

                <button type="submit" class="btn btn-primary" id="saveTaskButton">
                    Создать задачу
                </button>

            </div>

        </form>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>