<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Review;
use App\Models\User;

/**
 * Личный профиль (редактирование данных, смена пароля) и публичная страница пользователя.
 */
final class ProfileController extends Controller
{
    /**
     * Публичный профиль пользователя с рейтингом и отзывами.
     *
     * @param int $id Пользователь.
     * @return void
     */
    public function show(int $id): void
    {
        $profile = $this->findOr404(User::profile($id), 'Пользователь не найден.');
        $this->view('users/show', [
            'title'   => $profile['name'],
            'profile' => $profile,
            'reviews' => Review::forUser($id),
        ]);
    }

    /**
     * Форма редактирования собственного профиля.
     *
     * @return void
     */
    public function edit(): void
    {
        $this->view('profile/edit', ['title' => 'Мой профиль', 'user' => Auth::user()]);
    }

    /**
     * Сохранение данных профиля.
     *
     * @return void
     */
    public function update(): void
    {
        $id = (int) Auth::id();
        $v = (new Validator($_POST))
            ->field('name', 'Имя', ['required', 'min:2', 'max:100', 'regex:/^[\p{L}][\p{L}\s\-\.]*$/u'])
            ->field('email', 'E-mail', ['required', 'email', 'max:120', "unique:users,email,$id"])
            ->field('skills', 'Навыки', ['max:255', 'regex:/^[\p{L}\d\s,.+#\-]*$/u'])
            ->field('about', 'О себе', ['max:2000']);
        if ($v->fails()) {
            $this->backWithErrors('/profile', $v->errors());
        }
        $data = $v->validated();
        User::update($id, [
            'name'   => $data['name'],
            'email'  => $data['email'],
            'skills' => $data['skills'] ?: null,
            'about'  => $data['about'] ?: null,
        ]);
        Session::flash('success', 'Профиль обновлён.');
        redirect('/profile');
    }

    /**
     * Смена пароля (требуется текущий пароль).
     *
     * @return void
     */
    public function changePassword(): void
    {
        $user = Auth::user();
        $v = (new Validator($_POST))->field('password', 'Новый пароль', ['required', 'password', 'confirmed']);
        if (!User::verifyPassword($user, is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '')) {
            $v->addError('current_password', 'Текущий пароль указан неверно.');
        }
        if ($v->fails()) {
            $this->backWithErrors('/profile', $v->errors());
        }
        User::updatePassword((int) $user['id'], (string) $_POST['password']);
        Session::regenerate();
        Session::flash('success', 'Пароль изменён.');
        redirect('/profile');
    }
}
