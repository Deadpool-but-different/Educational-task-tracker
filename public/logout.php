<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/init.php';

// Выход разрешён только POST-запросом
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ./index.php');
    exit;
}

// Проверка CSRF-токена
$csrfToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($csrfToken) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrfToken)
) {
    http_response_code(403);
    exit('Не удалось подтвердить запрос.');
}

// Очистка данных сессии
$_SESSION = [];

// Удаление cookie сессии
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
            'samesite' => $params['samesite']
        ]
    );
}

// Завершение сессии
session_destroy();

header('Location: ./index.php');
exit;