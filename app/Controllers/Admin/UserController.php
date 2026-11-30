<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\User;

/**
 * Управление пользователями: просмотр, поиск, создание (в т.ч. администраторов),
 * редактирование, блокировка и удаление.
 */
final class UserController extends Controller
{
    /**
     * Список пользователей с поиском и фильтром по роли.
     *
     * @return void
     */
    public function index(): void
    {
        $search = mb_substr($this->query('q'), 0, 100);
        $role = $this->query('role');
        $this->view('admin/users/index', [
            'title'  => 'Пользователи',
            'users'  => User::search($search, $role),
            'search' => $search,
            'role'   => $role,
        ]);
    }

    /**
     * Форма создания учётной записи.
     *
     * @return void
     */
    public function create(): void
    {
        $this->view('admin/users/form', ['title' => 'Новый пользователь', 'user' => null]);
    }

    /**
     * Создание учётной записи с любой ролью, включая «администратор».
     *
     * @return void
     */
    public function store(): void
    {
        $v = $this->validator(null);
        $v->field('password', 'Пароль', ['required', 'password', 'confirmed']);
        if ($v->fails()) {
            $this->backWithErrors('/admin/users/create', $v->errors());
        }
        $data = $v->validated();
        User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => (string) $_POST['password'],
            'role'     => $data['role'],
        ]);
        Session::flash('success', sprintf('Пользователь %s (%s) создан.', $data['name'], label('role', $data['role'])));
        redirect('/admin/users');
    }

    /**
     * Форма редактирования пользователя.
     *
     * @param int $id Пользователь.
     * @return void
     */
    public function edit(int $id): void
    {
        $user = $this->findOr404(User::find($id), 'Пользователь не найден.');
        $this->view('admin/users/form', ['title' => 'Редактирование пользователя', 'user' => $user]);
    }

    /**
     * Сохранение изменений пользователя (пароль меняется, только если указан).
     *
     * @param int $id Пользователь.
     * @return void
     */
    public function update(int $id): void
    {
        $this->findOr404(User::find($id), 'Пользователь не найден.');
        $v = $this->validator($id);
        if (($_POST['password'] ?? '') !== '') {
            $v->field('password', 'Пароль', ['password', 'confirmed']);
        }
        if ($id === Auth::id() && ($_POST['role'] ?? '') !== 'admin') {
            $v->addError('role', 'Нельзя снять роль администратора с самого себя.');
        }
        if ($v->fails()) {
            $this->backWithErrors("/admin/users/$id/edit", $v->errors());
        }
        $data = $v->validated();
        User::update($id, ['name' => $data['name'], 'email' => $data['email'], 'role' => $data['role']]);
        if (($_POST['password'] ?? '') !== '') {
            User::updatePassword($id, (string) $_POST['password']);
        }
        Session::flash('success', 'Данные пользователя сохранены.');
        redirect('/admin/users');
    }

    /**
     * Блокировка / разблокировка пользователя.
     *
     * @param int $id Пользователь.
     * @return void
     */
    public function toggleBlock(int $id): void
    {
        $user = $this->findOr404(User::find($id), 'Пользователь не найден.');
        if ($id === Auth::id()) {
            Session::flash('error', 'Нельзя заблокировать самого себя.');
            redirect('/admin/users');
        }
        $blocked = (int) $user['is_blocked'] === 1 ? 0 : 1;
        User::update($id, ['is_blocked' => $blocked]);
        Session::flash('success', $blocked ? 'Пользователь заблокирован.' : 'Пользователь разблокирован.');
        redirect('/admin/users');
    }

    /**
     * Удаление пользователя (запрещено, если у него есть задачи, сделки или операции).
     *
     * @param int $id Пользователь.
     * @return void
     */
    public function delete(int $id): void
    {
        $this->findOr404(User::find($id), 'Пользователь не найден.');
        if ($id === Auth::id()) {
            Session::flash('error', 'Нельзя удалить собственную учётную запись.');
        } elseif (!User::delete($id)) {
            Session::flash('error', 'У пользователя есть задачи, сделки или финансовые операции — удаление запрещено. Используйте блокировку.');
        } else {
            Session::flash('success', 'Пользователь удалён.');
        }
        redirect('/admin/users');
    }

    /**
     * Общие правила проверки формы пользователя.
     *
     * @param int|null $id Редактируемый пользователь (для проверки уникальности e-mail).
     * @return Validator
     */
    private function validator(?int $id): Validator
    {
        $unique = 'unique:users,email' . ($id ? ",$id" : '');
        return (new Validator($_POST))
            ->field('name', 'Имя', ['required', 'min:2', 'max:100', 'regex:/^[\p{L}][\p{L}\s\-\.]*$/u'])
            ->field('email', 'E-mail', ['required', 'email', 'max:120', $unique])
            ->field('role', 'Роль', ['required', 'in:customer,freelancer,admin']);
    }
}
