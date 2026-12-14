<?php

$pageTitle = $pageTitle ?? 'Учебный трекер';
$activePage = $activePage ?? '';

$user = $_SESSION['user'] ?? null;
$isLoggedIn = is_array($user);

$role = $isLoggedIn ? ($user['role'] ?? '') : '';

?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Учебный трекер задач — удобное планирование и контроль учебных заданий.">

    <title>
        <?= e($pageTitle) ?> | Учебный трекер
    </title>

    <link rel="stylesheet" href="../public/assets/css/style.css">
</head>

<body>

    <header class="site-header">

        <div class="container header-inner">

            <a href="../public/index.php" class="logo">
                <span class="logo-icon">✓</span>
                <span>StudyTrack</span>
            </a>

            <nav class="navigation" aria-label="Основная навигация">

                <?php if ($isLoggedIn): ?>

                    <a href="../public/main.php" <?= $activePage === 'main' ? 'aria-current="page"' : '' ?>>
                        Мои задачи
                    </a>

                    <a href="../public/profile.php" <?= $activePage === 'profile' ? 'aria-current="page"' : '' ?>>
                        Профиль
                    </a>

                    <?php if ($role === 'admin'): ?>

                        <a href="../public/admin.php" <?= $activePage === 'admin' ? 'aria-current="page"' : '' ?>>
                            Панель управления
                        </a>

                    <?php endif; ?>

                <?php endif; ?>

            </nav>

            <div class="header-actions">

                <?php if ($isLoggedIn): ?>

                    <form method="POST" action="../public/logout.php">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token'] ?? '') ?>">

                        <button type="submit" class="btn btn-outline">
                            Выйти
                        </button>
                    </form>

                <?php else: ?>

                    <a href="../public/login.php" class="login-link">
                        Войти
                    </a>

                    <a href="../public/registration.php" class="btn btn-primary">
                        Регистрация
                    </a>

                <?php endif; ?>

            </div>

        </div>

    </header>

    <main>