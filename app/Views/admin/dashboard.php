<?php
/**
 * @var array<string, mixed>             $users
 * @var array<string, int>               $tasks
 * @var array<string, int>               $deals
 * @var array<int, array<string, mixed>> $disputes
 * @var array<int, array<string, mixed>> $recentUsers
 */
use App\Core\View;
?>
<h1>Панель администратора</h1>
<?= View::partial('partials/admin_nav') ?>

<div class="stats-grid stats-row">
    <div class="stat"><b><?= (int) $users['total'] ?></b><span>пользователей
        (<?= (int) $users['customers'] ?> зак. / <?= (int) $users['freelancers'] ?> исп. / <?= (int) $users['admins'] ?> адм.)</span></div>
    <div class="stat"><b><?= $tasks['open'] ?></b><span>открытых задач (в работе: <?= $tasks['in_progress'] ?>)</span></div>
    <div class="stat"><b><?= money($deals['escrow']) ?></b><span>заморожено в <?= $deals['active'] + $deals['disputed'] ?> активных сделках</span></div>
    <div class="stat"><b><?= money($deals['fees']) ?></b><span>доход площадки (оборот <?= money($deals['turnover']) ?>)</span></div>
</div>

<div class="two-col even">
    <section class="card">
        <h2>Открытые споры (<?= count($disputes) ?>)</h2>
        <?php if (!$disputes): ?><p class="muted">Споров нет.</p><?php endif; ?>
        <?php foreach ($disputes as $d): ?>
            <a class="deal-row" href="<?= url('/deals/' . (int) $d['id']) ?>">
                <span>№<?= (int) $d['id'] ?> · <?= e($d['task_title']) ?></span>
                <span><?= money((int) $d['amount']) ?></span>
                <span class="btn btn-sm btn-primary">Рассмотреть</span>
            </a>
        <?php endforeach; ?>
    </section>
    <section class="card">
        <h2>Новые пользователи</h2>
        <table class="table">
            <?php foreach ($recentUsers as $u): ?>
                <tr>
                    <td><a href="<?= url('/admin/users/' . (int) $u['id'] . '/edit') ?>"><?= e($u['name']) ?></a></td>
                    <td><?= e(label('role', $u['role'])) ?></td>
                    <td class="muted small"><?= format_date($u['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <a class="btn btn-primary btn-sm" href="<?= url('/admin/users/create') ?>">+ Создать пользователя / администратора</a>
    </section>
</div>
