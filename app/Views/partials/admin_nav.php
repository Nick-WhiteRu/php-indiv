<?php
/** Вложенное меню раздела администратора. */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$items = [
    '/admin' => 'Обзор',
    '/admin/users' => 'Пользователи',
    '/admin/tasks' => 'Задачи',
    '/admin/categories' => 'Категории',
    '/admin/deals' => 'Сделки и арбитраж',
    '/admin/transactions' => 'Финансы',
];
?>
<nav class="sub-nav">
    <?php foreach ($items as $href => $text): ?>
        <a href="<?= url($href) ?>" class="<?= $path === base_path_url() . $href ? 'active' : '' ?>"><?= e($text) ?></a>
    <?php endforeach; ?>
</nav>
