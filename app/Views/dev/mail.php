<?php
/**
 * Почтовый ящик разработчика (только в режиме debug).
 *
 * @var array<int, array{to: string, subject: string, date: string, html: string, file: string}> $mails
 */
?>
<h1>Почта (режим разработки)</h1>
<div class="alert alert-warning">Раздел доступен только при <code>app.debug = true</code>. Здесь показываются письма,
    сохранённые драйвером <code>log</code> в каталог <code>storage/mail</code>. На боевом сервере включите SMTP и отключите debug.</div>
<?php if (!$mails): ?><p class="muted">Писем пока нет.</p><?php endif; ?>
<?php foreach ($mails as $mail): ?>
    <details class="card mail" <?= $mail === $mails[0] ? 'open' : '' ?>>
        <summary><b><?= e($mail['subject']) ?></b> → <?= e($mail['to']) ?> <span class="muted small"><?= e($mail['date']) ?></span></summary>
        <div class="mail-body"><?= $mail['html'] /* HTML сформирован шаблоном приложения, все данные в нём экранированы */ ?></div>
    </details>
<?php endforeach; ?>
