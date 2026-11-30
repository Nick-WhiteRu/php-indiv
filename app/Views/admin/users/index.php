<?php
/**
 * @var array<int, array<string, mixed>> $users
 * @var string                           $search
 * @var string                           $role
 */
use App\Core\Auth;
use App\Core\View;
?>
<h1>Пользователи</h1>
<?= View::partial('partials/admin_nav') ?>
<div class="toolbar">
    <form class="inline-search" method="get" action="<?= url('/admin/users') ?>">
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Имя или e-mail" maxlength="100">
        <select name="role">
            <option value="">Все роли</option>
            <?php foreach (['customer', 'freelancer', 'admin'] as $r): ?>
                <option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= e(label('role', $r)) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn" type="submit">Найти</button>
    </form>
    <a class="btn btn-primary" href="<?= url('/admin/users/create') ?>">+ Новый пользователь</a>
</div>
<div class="table-wrap">
    <table class="table">
        <thead><tr><th>ID</th><th>Имя</th><th>E-mail</th><th>Роль</th><th class="num">Баланс</th><th>Регистрация</th><th>Статус</th><th>Действия</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr class="<?= (int) $u['is_blocked'] === 1 ? 'row-muted' : '' ?>">
                <td><?= (int) $u['id'] ?></td>
                <td><a href="<?= url('/users/' . (int) $u['id']) ?>"><?= e($u['name']) ?></a></td>
                <td><?= e($u['email']) ?></td>
                <td><span class="tag role-<?= e($u['role']) ?>"><?= e(label('role', $u['role'])) ?></span></td>
                <td class="num"><?= money((int) $u['balance']) ?></td>
                <td><?= format_date($u['created_at']) ?></td>
                <td><?= (int) $u['is_blocked'] === 1 ? 'Заблокирован' : 'Активен' ?></td>
                <td class="actions">
                    <a class="btn btn-sm" href="<?= url('/admin/users/' . (int) $u['id'] . '/edit') ?>">Изменить</a>
                    <?php if ((int) $u['id'] !== Auth::id()): ?>
                        <form method="post" action="<?= url('/admin/users/' . (int) $u['id'] . '/block') ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <button class="btn btn-sm" type="submit"><?= (int) $u['is_blocked'] === 1 ? 'Разблокировать' : 'Заблокировать' ?></button>
                        </form>
                        <form method="post" action="<?= url('/admin/users/' . (int) $u['id'] . '/delete') ?>" class="inline-form"
                              data-confirm="Удалить пользователя <?= e($u['name']) ?>?">
                            <?= csrf_field() ?>
                            <button class="btn btn-sm btn-danger" type="submit">Удалить</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
