<?php
/**
 * @var array<int, array<string, mixed>> $deals
 * @var string                           $status
 */
use App\Core\View;
?>
<h1>Сделки и арбитраж</h1>
<?= View::partial('partials/admin_nav') ?>
<nav class="filter-tabs">
    <a href="<?= url('/admin/deals') ?>" class="<?= $status === '' ? 'active' : '' ?>">Все</a>
    <?php foreach (['disputed', 'in_progress', 'submitted', 'completed', 'refunded'] as $s): ?>
        <a href="<?= url('/admin/deals', ['status' => $s]) ?>" class="<?= $status === $s ? 'active' : '' ?>"><?= e(label('deal', $s)) ?></a>
    <?php endforeach; ?>
</nav>
<div class="table-wrap">
    <table class="table">
        <thead><tr><th>№</th><th>Задача</th><th>Заказчик</th><th>Исполнитель</th><th class="num">Сумма</th><th class="num">Комиссия</th><th>Статус</th><th>Обновлена</th></tr></thead>
        <tbody>
        <?php foreach ($deals as $d): ?>
            <tr>
                <td><a href="<?= url('/deals/' . (int) $d['id']) ?>">№<?= (int) $d['id'] ?></a></td>
                <td><?= e($d['task_title']) ?></td>
                <td><?= e($d['customer_name']) ?></td>
                <td><?= e($d['freelancer_name']) ?></td>
                <td class="num"><?= money((int) $d['amount']) ?></td>
                <td class="num"><?= money((int) $d['fee']) ?></td>
                <td><span class="tag status-<?= e($d['status']) ?>"><?= e(label('deal', $d['status'])) ?></span></td>
                <td><?= format_date($d['updated_at'], true) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$deals): ?><tr><td colspan="8" class="muted center">Сделок нет.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
