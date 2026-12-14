<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/init.php';

// Перенаправление уже авторизованного пользователя
if (isset($_SESSION['user']['role'])) {
    header(
        'Location: ' . (
            $_SESSION['user']['role'] === 'admin'
            ? './admin.php'
            : './main.php'
        )
    );
    exit;
}

$pdo = require __DIR__ . '/../config/database.php';

$pageTitle = 'Вход';
$activePage = 'login';

$errors = [];
$email = '';

// Получение сообщений после перенаправления
$successMessage = $_SESSION['flash_success'] ?? '';
$errors = $_SESSION['flash_errors'] ?? [];
$email = $_SESSION['flash_email'] ?? '';

unset(
    $_SESSION['flash_success'],
    $_SESSION['flash_errors'],
    $_SESSION['flash_email']
);

// Создание CSRF-токена
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['csrf_token'], $csrfToken)
    ) {
        $errors[] = 'Сессия формы устарела. Обновите страницу и попробуйте снова.';
    } else {
        $emailInput = $_POST['email'] ?? '';
        $passwordInput = $_POST['password'] ?? '';

        $email = is_string($emailInput)
            ? strtolower(trim($emailInput))
            : '';

        $password = is_string($passwordInput)
            ? $passwordInput
            : '';

        if ($email === '' || $password === '') {
            $errors[] = 'Заполните все поля.';
        } elseif (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 254
        ) {
            $errors[] = 'Введите корректный адрес электронной почты.';
        } else {
            try {
                // Получение пользователя и его роли
                $statement = $pdo->prepare(
                    'SELECT
                        users.id,
                        users.name,
                        users.email,
                        users.password_hash,
                        roles.name AS role
                     FROM users
                     INNER JOIN roles
                        ON users.role_id = roles.id
                     WHERE users.email = :email
                     LIMIT 1'
                );

                $statement->execute([
                    'email' => $email
                ]);

                $user = $statement->fetch();

                if (
                    !$user ||
                    !password_verify($password, $user['password_hash'])
                ) {
                    $errors[] = 'Неверный адрес электронной почты или пароль.';
                } elseif (
                    !in_array($user['role'], ['student', 'admin'], true)
                ) {
                    $errors[] = 'Не удалось выполнить вход. Обратитесь к администратору.';
                } else {
                    session_regenerate_id(true);

                    // Сохранение данных пользователя в сессии
                    // Название роли остаётся строкой: student или admin
                    $_SESSION['user'] = [
                        'id' => (int) $user['id'],
                        'name' => $user['name'],
                        'email' => $user['email'],
                        'role' => $user['role']
                    ];

                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    header(
                        'Location: ' . (
                            $user['role'] === 'admin'
                            ? './admin.php'
                            : './main.php'
                        )
                    );
                    exit;
                }

            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $errors[] = 'Произошла ошибка. Попробуйте позже.';
            }
        }
    }

    // Сохранение результата и перенаправление на GET
    if (!empty($errors)) {
        $_SESSION['flash_errors'] = $errors;
        $_SESSION['flash_email'] = $email;
    }

    header('Location: ./login.php');
    exit;
}

require_once __DIR__ . '/../includes/header.php';

?>

<section class="auth-section">
    <div class="auth-card">

        <div class="auth-heading">
            <div class="auth-icon">✓</div>
            <h1>С возвращением!</h1>
            <p>Войдите в свой аккаунт StudyTrack</p>
        </div>

        <?php if ($successMessage !== ''): ?>
            <div class="form-success">
                <?= e($successMessage) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="form-errors" role="alert">
                <?php foreach ($errors as $error): ?>
                    <p><?= e($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="./login.php">

            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

            <div class="form-group">
                <label for="email">Электронная почта</label>
                <input type="email" id="email" name="email" placeholder="example@mail.com" value="<?= e($email) ?>"
                    maxlength="254" autocomplete="email" required>
            </div>

            <div class="form-group">
                <label for="password">Пароль</label>
                <input type="password" id="password" name="password" placeholder="Введите пароль"
                    autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn btn-primary auth-submit">
                Войти
            </button>

        </form>

        <div class="auth-footer">
            Нет аккаунта?
            <a href="./registration.php">Зарегистрироваться</a>
        </div>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>