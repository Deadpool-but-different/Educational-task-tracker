<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/init.php';

// Проверка авторизации
if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
    header('Location: ./login.php');
    exit;
}

$pdo = require __DIR__ . '/../config/database.php';

$userId = (int) $_SESSION['user']['id'];

$pageTitle = 'Мой профиль';
$activePage = 'profile';

// Получение категорий из базы данных
$stmt = $pdo->query(
    'SELECT name FROM categories ORDER BY id'
);

$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Проверка существования аккаунта
$stmt = $pdo->prepare(
    'SELECT id FROM users WHERE id = :id'
);
$stmt->execute(['id' => $userId]);

if (!$stmt->fetch()) {
    $_SESSION = [];
    session_destroy();

    header('Location: ./login.php');
    exit;
}

// Получение сообщений после перенаправления
$errors = $_SESSION['flash_errors'] ?? [];

unset($_SESSION['flash_errors']);

// Создание CSRF-токена
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Обработка удаления аккаунта
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];

    $token = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        $errors[] = 'Ошибка проверки безопасности. Обновите страницу.';
    } elseif (!is_string($action) || $action !== 'delete') {
        $errors[] = 'Некорректный запрос.';
    }

    if (empty($errors)) {
        try {
            // Удаление аккаунта и связанных с ним задач
            $stmt = $pdo->prepare(
                'DELETE FROM users WHERE id = :id'
            );

            $stmt->execute(['id' => $userId]);

            // Завершение пользовательской сессии
            $_SESSION = [];

            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();

                setcookie(
                    session_name(),
                    '',
                    [
                        'expires' => time() - 42000,
                        'path' => $params['path'],
                        'domain' => $params['domain'],
                        'secure' => $params['secure'],
                        'httponly' => $params['httponly'],
                        'samesite' => $params['samesite'] ?? 'Lax'
                    ]
                );
            }

            session_destroy();

            header('Location: ./login.php?deleted=1');
            exit;

        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $errors[] = 'Не удалось удалить аккаунт. Попробуйте позже.';
        }
    }

    // Сохранение ошибки для отображения после перенаправления
    if (!empty($errors)) {
        $_SESSION['flash_errors'] = $errors;
    }

    header('Location: ./profile.php');
    exit;
}

// Получение общего количества задач
$stmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM notes
     WHERE user_id = :user_id'
);
$stmt->execute(['user_id' => $userId]);

$totalNotes = (int) $stmt->fetchColumn();

// Получение количества задач по категориям
$stmt = $pdo->prepare(
    'SELECT categories.name, COUNT(notes.id) AS total
     FROM categories
     LEFT JOIN notes
        ON notes.category_id = categories.id
        AND notes.user_id = :user_id
     GROUP BY categories.id, categories.name
     ORDER BY categories.id'
);

$stmt->execute(['user_id' => $userId]);

$categoryStats = [];

foreach ($stmt->fetchAll() as $row) {
    $categoryStats[$row['name']] = (int) $row['total'];
}

require __DIR__ . '/../includes/header.php';

?>

<section class="profile-section">
    <div class="container">

        <div class="profile-heading">
            <h1>Мой профиль</h1>
            <p>Статистика ваших задач.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="form-errors" role="alert">
                <?php foreach ($errors as $error): ?>
                    <p><?= e($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Статистика заметок -->
        <div class="profile-card">
            <h2>Мои задачи</h2>

            <div class="profile-total">
                <span><?= $totalNotes ?></span>
                <p>Всего задач</p>
            </div>

            <div class="category-stats">
                <?php foreach ($categoryStats as $category => $count): ?>
                    <div class="category-stat">
                        <span><?= e($category) ?></span>
                        <strong><?= $count ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Удаление аккаунта -->
        <div class="profile-card profile-danger">
            <h2>Удаление аккаунта</h2>

            <p>
                Вы можете полностью удалить свой аккаунт.
                Все связанные с ним задачи также будут удалены.
            </p>

            <button type="button" class="btn btn-danger" id="openDeleteDialog">
                Удалить аккаунт
            </button>
        </div>

    </div>
</section>

<!-- Окно подтверждения удаления -->
<dialog class="delete-dialog" id="deleteConfirmDialog">

    <div class="delete-dialog-content">

        <h2>Удаление аккаунта</h2>

        <p>
            Вы уверены, что хотите удалить аккаунт?
            Это действие невозвратно, все ваши задачи также будут удалены.
        </p>

        <form method="POST" action="./profile.php" id="deleteAccountForm">

            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="action" value="delete">

            <div class="delete-dialog-actions">

                <button type="submit" class="btn btn-danger">
                    Да, удалить
                </button>

                <button type="button" class="btn btn-secondary" id="cancelDelete">
                    Нет, отмена
                </button>

            </div>

        </form>

    </div>

</dialog>

<script src="./assets/js/script.js" defer></script>

<?php require __DIR__ . '/../includes/footer.php'; ?>