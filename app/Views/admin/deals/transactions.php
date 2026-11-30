<?php
/**
 * @var array<int, array<string, mixed>> $transactions
 * @var string                           $type
 * @var string[]                         $types
 */
use App\Core\View;
?>
<h1>Финансовые операции</h1>
<?= View::partial('partials/admin_nav') ?>
<nav class="filter-tabs">
    <a href="<?= url('/admin/transactions') ?>" class="<?= $type === '' ? 'active' : '' ?>">Все</a>
    <?php foreach ($types as $t): ?>
        <a href="<?= url('/admin/transactions', ['type' => $t]) ?>" class="<?= $type === $t ? 'active' : '' ?>"><?= e(label('tx', $t)) ?></a>
    <?php endforeach; ?>
</nav>
<div class="table-wrap">
    <table class="table">
        <thead><tr><th>ID</th><th>Дата</th><th>Пользователь</th><th>Тип</th><th>Описание</th><th class="num">Сумма</th><th class="num">Баланс после</th></tr></thead>
        <tbody>
        <?php foreach ($transactions as $t): ?>
            <tr>
                <td><?= (int) $t['id'] ?></td>
                <td><?= format_date($t['created_at'], true) ?></td>
                <td><?= e($t['user_name']) ?> <span class="muted small"><?= e($t['user_email']) ?></span></td>
                <td><?= e(label('tx', $t['type'])) ?></td>
                <td><?= e($t['description']) ?></td>
                <td class="num <?= (int) $t['amount'] >= 0 ? 'plus' : 'minus' ?>"><?= ((int) $t['amount'] >= 0 ? '+' : '−') . money(abs((int) $t['amount'])) ?></td>
                <td class="num"><?= money((int) $t['balance_after']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
