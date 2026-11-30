<?php
/**
 * Личный кабинет.
 *
 * @var array<string, mixed>             $user
 * @var array<int, array<string, mixed>> $tasks
 * @var array<int, array<string, mixed>> $proposals
 * @var array<int, array<string, mixed>> $deals
 * @var int                              $activeCount
 * @var int                              $inEscrow
 */
$role = $user['role'];
?>
<h1>Личный кабинет</h1>
<p class="muted"><?= e($user['name']) ?> · <?= e(label('role', $role)) ?></p>

<div class="stats-grid stats-row">
    <div class="stat"><b><?= money((int) $user['balance']) ?></b><span>на балансе</span></div>
    <div class="stat"><b><?= $activeCount ?></b><span>активных сделок</span></div>
    <div class="stat"><b><?= money($inEscrow) ?></b><span><?= $role === 'freelancer' ? 'ожидает выплаты' : 'зарезервировано' ?></span></div>
    <div class="stat"><b><?= count($deals) ?></b><span>всего сделок</span></div>
</div>

<?php if ($role === 'admin'): ?>
    <div class="card">Вы вошли как администратор. <a class="btn btn-primary btn-sm" href="<?= url('/admin') ?>">Перейти в панель администратора</a></div>
<?php endif; ?>

<?php if ($role === 'customer'): ?>
    <section>
        <div class="section-head">
            <h2>Мои задачи</h2>
            <a class="btn btn-primary btn-sm" href="<?= url('/tasks/create') ?>">+ Создать задачу</a>
        </div>
        <?php if (!$tasks): ?>
            <div class="card empty">Вы ещё не опубликовали ни одной задачи.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Задача</th><th>Бюджет</th><th>Срок</th><th>Отклики</th><th>Статус</th></tr></thead>
                    <tbody>
                    <?php foreach ($tasks as $t): ?>
                        <tr>
                            <td><a href="<?= url('/tasks/' . (int) $t['id']) ?>"><?= e($t['title']) ?></a></td>
                            <td><?= money((int) $t['budget']) ?></td>
                            <td><?= format_date($t['deadline']) ?></td>
                            <td><?= (int) $t['proposals_count'] ?></td>
                            <td><span class="tag status-<?= e($t['status']) ?>"><?= e(label('task', $t['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php if ($role === 'freelancer'): ?>
    <section>
        <div class="section-head">
            <h2>Мои отклики</h2>
            <a class="btn btn-primary btn-sm" href="<?= url('/tasks') ?>">Найти задачи</a>
        </div>
        <?php if (!$proposals): ?>
            <div class="card empty">Вы ещё не откликались на задачи.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Задача</th><th>Моя цена</th><th>Срок</th><th>Статус отклика</th><th>Статус задачи</th></tr></thead>
                    <tbody>
                    <?php foreach ($proposals as $p): ?>
                        <tr>
                            <td><a href="<?= url('/tasks/' . (int) $p['task_id']) ?>"><?= e($p['task_title']) ?></a></td>
                            <td><?= money((int) $p['price']) ?></td>
                            <td><?= plural((int) $p['days'], 'день', 'дня', 'дней') ?></td>
                            <td><span class="tag status-<?= e($p['status']) ?>"><?= e(label('proposal', $p['status'])) ?></span></td>
                            <td><?= e(label('task', $p['task_status'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php if ($role !== 'admin'): ?>
    <section>
        <div class="section-head"><h2>Сделки</h2><a href="<?= url('/deals') ?>">Все сделки →</a></div>
        <?php if (!$deals): ?>
            <div class="card empty">Сделок пока нет.</div>
        <?php endif; ?>
        <?php foreach (array_slice($deals, 0, 5) as $d): ?>
            <a class="card deal-row" href="<?= url('/deals/' . (int) $d['id']) ?>">
                <span>№<?= (int) $d['id'] ?> · <?= e($d['task_title']) ?></span>
                <span><?= money((int) $d['amount']) ?></span>
                <span class="tag status-<?= e($d['status']) ?>"><?= e(label('deal', $d['status'])) ?></span>
            </a>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
<p><a href="<?= url('/profile') ?>">Редактировать профиль и пароль →</a></p>
