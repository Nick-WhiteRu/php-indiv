<?php
/**
 * Общий макет страниц.
 *
 * @var string $content HTML основного содержимого
 * @var string $title   Заголовок страницы
 */
use App\Core\Auth;
use App\Core\Session;

$user = Auth::user();
$flash = Session::pullFlash();
$current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$nav = static fn (string $path): string => str_starts_with((string) $current, base_path_url() . $path) ? ' class="active"' : '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? '') ?> — SafeTask</title>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%234f46e5'/%3E%3Cpath d='M9 16l5 5 9-10' stroke='white' stroke-width='3' fill='none'/%3E%3C/svg%3E">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="<?= url('/') ?>"><span class="logo-mark">✓</span> SafeTask</a>
        <button class="nav-toggle" type="button" aria-label="Меню" data-toggle="nav">☰</button>
        <nav class="main-nav" id="main-nav">
            <a href="<?= url('/tasks') ?>"<?= $nav('/tasks') ?>>Задачи</a>
            <a href="<?= url('/how-it-works') ?>"<?= $nav('/how-it-works') ?>>Безопасная сделка</a>
            <?php if ($user): ?>
                <?php if ($user['role'] === 'customer'): ?>
                    <a href="<?= url('/tasks/create') ?>" class="btn btn-sm btn-primary">+ Создать задачу</a>
                <?php endif; ?>
                <a href="<?= url('/deals') ?>"<?= $nav('/deals') ?>>Сделки</a>
                <a href="<?= url('/wallet') ?>"<?= $nav('/wallet') ?>>Кошелёк <span class="badge"><?= money((int) $user['balance']) ?></span></a>
                <a href="<?= url('/dashboard') ?>"<?= $nav('/dashboard') ?>>Кабинет</a>
                <?php if ($user['role'] === 'admin'): ?>
                    <a href="<?= url('/admin') ?>"<?= $nav('/admin') ?>>Админка</a>
                <?php endif; ?>
                <form method="post" action="<?= url('/logout') ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="link-button" title="<?= e($user['email']) ?>">Выйти (<?= e($user['name']) ?>)</button>
                </form>
            <?php else: ?>
                <a href="<?= url('/login') ?>"<?= $nav('/login') ?>>Вход</a>
                <a href="<?= url('/register') ?>" class="btn btn-sm btn-primary">Регистрация</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container main">
    <?php foreach ($flash as $item): ?>
        <div class="alert alert-<?= e($item['type']) ?>" role="alert"><?= e($item['message']) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <span>© <?= date('Y') ?> SafeTask — биржа микрозадач с безопасной сделкой. Учебный проект.</span>
        <span>
            <a href="<?= url('/how-it-works') ?>">Правила сделки</a>
            <?php if (config('app.debug')): ?> · <a href="<?= url('/dev/mail') ?>">Почта (dev)</a><?php endif; ?>
        </span>
    </div>
</footer>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
