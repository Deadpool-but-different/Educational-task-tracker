<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/init.php';

// Перенаправление авторизованного пользователя
if (isset($_SESSION['user'])) {
    $role = $_SESSION['user']['role'] ?? '';

    header(
        'Location: ' . (
            $role === 'admin'
            ? './admin.php'
            : './main.php'
        )
    );
    exit;
}

$pdo = require __DIR__ . '/../config/database.php';

$pageTitle = 'Регистрация';
$activePage = 'registration';

$errors = [];
$name = '';
$email = '';

// Получение данных после перенаправления
$errors = $_SESSION['flash_errors'] ?? [];
$name = $_SESSION['flash_name'] ?? '';
$email = $_SESSION['flash_email'] ?? '';

unset(
    $_SESSION['flash_errors'],
    $_SESSION['flash_name'],
    $_SESSION['flash_email']
);

// Создание CSRF-токена
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        $errors[] = 'Ошибка проверки безопасности. Обновите страницу.';
    }

    // Получение и проверка типов данных
    $nameInput = $_POST['name'] ?? '';
    $emailInput = $_POST['email'] ?? '';
    $passwordInput = $_POST['password'] ?? '';
    $passwordConfirmInput = $_POST['password_confirm'] ?? '';

    $name = is_string($nameInput)
        ? trim($nameInput)
        : '';

    $email = is_string($emailInput)
        ? strtolower(trim($emailInput))
        : '';

    $password = is_string($passwordInput)
        ? $passwordInput
        : '';

    $passwordConfirm = is_string($passwordConfirmInput)
        ? $passwordConfirmInput
        : '';

    // Проверка имени
    $nameLength = function_exists('mb_strlen')
        ? mb_strlen($name, 'UTF-8')
        : strlen($name);

    if ($name === '') {
        $errors[] = 'Введите имя.';
    } elseif ($nameLength > 100) {
        $errors[] = 'Имя не должно превышать 100 символов.';
    }

    // Проверка электронной почты
    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 254
    ) {
        $errors[] = 'Введите корректный адрес электронной почты.';
    }

    // Проверка пароля
    if (!preg_match('/\A[A-Za-z0-9]{6,72}\z/', $password)) {
        $errors[] = 'Пароль должен содержать от 6 до 72 символов и включать только латинские буквы и цифры.';
    }

    if ($password !== $passwordConfirm) {
        $errors[] = 'Пароли не совпадают.';
    }

    // Регистрация пользователя
    if (empty($errors)) {
        try {
            // Получение ID роли студента
            $roleStatement = $pdo->prepare(
                'SELECT id
                 FROM roles
                 WHERE name = :role
                 LIMIT 1'
            );

            $roleStatement->execute([
                'role' => 'student'
            ]);

            $roleId = $roleStatement->fetchColumn();

            if ($roleId === false) {
                $errors[] = 'Не удалось выполнить регистрацию. Роль пользователя не найдена.';
            } else {
                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Добавление пользователя с использованием role_id
                $statement = $pdo->prepare(
                    'INSERT INTO users (name, email, password_hash, role_id)
                     VALUES (:name, :email, :password_hash, :role_id)'
                );

                $statement->execute([
                    'name' => $name,
                    'email' => $email,
                    'password_hash' => $passwordHash,
                    'role_id' => (int) $roleId
                ]);

                $_SESSION['flash_success'] =
                    'Регистрация прошла успешно! Теперь войдите в аккаунт.';

                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: ./login.php');
                exit;
            }

        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors[] = 'Пользователь с такой почтой уже существует.';
            } else {
                error_log($exception->getMessage());
                $errors[] = 'Не удалось выполнить регистрацию. Попробуйте позже.';
            }
        }
    }

    // Сохранение ошибок и безопасных полей формы
    if (!empty($errors)) {
        $_SESSION['flash_errors'] = $errors;
        $_SESSION['flash_name'] = $name;
        $_SESSION['flash_email'] = $email;
    }

    header('Location: ./registration.php');
    exit;
}

require_once __DIR__ . '/../includes/header.php';

?>

<section class="auth-section">

    <div class="auth-card">

        <div class="auth-heading">
            <div class="auth-icon">✓</div>

            <h1>Создание аккаунта</h1>

            <p>
                Зарегистрируйся, чтобы начать планировать
                свои учебные задачи.
            </p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="form-errors" role="alert">
                <?php foreach ($errors as $error): ?>
                    <p><?= e($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form action="./registration.php" method="POST">

            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

            <div class="form-group">
                <label for="name">Имя пользователя</label>
                <input type="text" id="name" name="name" placeholder="Введите ваше имя" value="<?= e($name) ?>"
                    maxlength="100" autocomplete="name" required>
            </div>

            <div class="form-group">
                <label for="email">Электронная почта</label>
                <input type="email" id="email" name="email" placeholder="example@mail.com" value="<?= e($email) ?>"
                    maxlength="254" autocomplete="email" required>
            </div>

            <div class="form-group">
                <label for="password">Пароль</label>
                <input type="password" id="password" name="password" placeholder="Не менее 6 символов" minlength="6"
                    maxlength="72" autocomplete="new-password" required>
            </div>

            <div class="form-group">
                <label for="password_confirm">Повторите пароль</label>
                <input type="password" id="password_confirm" name="password_confirm"
                    placeholder="Введите пароль ещё раз" minlength="6" maxlength="72" autocomplete="new-password"
                    required>
            </div>

            <button type="submit" class="btn btn-primary auth-submit">
                Зарегистрироваться
            </button>

        </form>

        <div class="auth-footer">
            Уже есть аккаунт?
            <a href="./login.php">Войти</a>
        </div>

    </div>

</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>