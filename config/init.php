<?php

declare(strict_types=1);

// Настройки cookie пользовательской сессии
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax'
]);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Базовые HTTP-заголовки безопасности
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'");

// Безопасный вывод данных в HTML
function e(string $value): string
{
    return htmlspecialchars(
        $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// httponly защищает cookie от чтения через JavaScript.
// samesite помогает снизить риск CSRF-атак.
// nosniff запрещает браузеру самостоятельно определять MIME-тип файлов.
// Content-Security-Policy ограничивает источники загружаемых ресурсов.
// e() будет использоваться для безопасного вывода пользовательских данных.