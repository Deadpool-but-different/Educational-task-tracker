<?php

require_once __DIR__ . '/../config/init.php';

$pageTitle = 'Главная';
$activePage = 'home';

require_once __DIR__ . '/../includes/header.php';

?>

<section class="hero">

    <div class="container hero-content">

        <div class="hero-label">
            <span class="status-dot"></span>
            Твой помощник в учёбе
        </div>

        <h1>
            Учёба под контролем.
            <span>Задача за задачей.</span>
        </h1>

        <p class="hero-description">
            Планируй учебные задания, устанавливай сроки
            и отслеживай свой прогресс в одном месте.
            Больше порядка — меньше забытых дел.
        </p>

        <div class="hero-actions">

            <a href="./registration.php" class="btn btn-primary btn-large">
                Начать работу
                <span aria-hidden="true">→</span>
            </a>

            <a href="./login.php" class="btn btn-outline btn-large">
                Уже есть аккаунт?
            </a>

        </div>

        <div class="hero-note">
            Просто. Удобно. В твоём темпе.
        </div>

    </div>

</section>


<section class="features">

    <div class="container">

        <div class="section-heading">
            <span class="section-label">ВОЗМОЖНОСТИ</span>

            <h2>Всё необходимое для учёбы</h2>

            <p>
                Организуй задания и освободи время
                для действительно важных вещей.
            </p>
        </div>

        <div class="features-grid">

            <article class="feature-card">

                <div class="feature-icon">✓</div>

                <h3>Управление задачами</h3>

                <p>
                    Создавай, редактируй и удаляй учебные
                    задания в одном удобном списке.
                </p>

            </article>


            <article class="feature-card">

                <div class="feature-icon">◷</div>

                <h3>Контроль сроков</h3>

                <p>
                    Устанавливай даты выполнения
                    и следи за приближающимися дедлайнами.
                </p>

            </article>


            <article class="feature-card">

                <div class="feature-icon">↗</div>

                <h3>Отслеживание прогресса</h3>

                <p>
                    Меняй статусы заданий и наблюдай,
                    сколько работы уже выполнено.
                </p>

            </article>

        </div>

    </div>

</section>


<section class="final-cta">

    <div class="container cta-content">

        <h2>Пора навести порядок в учёбе?</h2>

        <p>
            Создай аккаунт и начни планировать свои задачи.
        </p>

        <a href="./registration.php" class="btn btn-light btn-large">
            Создать аккаунт
        </a>

    </div>

</section>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>