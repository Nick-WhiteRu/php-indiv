<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Captcha;
use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\LoginAttempt;
use App\Models\User;

/**
 * Регистрация, вход, выход и выдача изображения CAPTCHA.
 */
final class AuthController extends Controller
{
    /** Заглушка-хеш: проверяется, даже если пользователь не найден, чтобы время ответа не выдавало существование e-mail. */
    private const DUMMY_HASH = '$2y$10$B7yTksQgECL8k0EdikarvOMqgFieGmdf2yEKHi1Zqeift2dMR7EMe';

    /**
     * Форма регистрации.
     *
     * @return void
     */
    public function showRegister(): void
    {
        $this->view('auth/register', ['title' => 'Регистрация']);
    }

    /**
     * Обработка регистрации: валидация, CAPTCHA, создание пользователя и автоматический вход.
     *
     * @return void
     */
    public function register(): void
    {
        $v = new Validator($_POST);
        $v->field('name', 'Имя', ['required', 'min:2', 'max:100', 'regex:/^[\p{L}][\p{L}\s\-\.]*$/u'])
          ->field('email', 'E-mail', ['required', 'email', 'max:120', 'unique:users,email'])
          ->field('password', 'Пароль', ['required', 'password', 'confirmed'])
          ->field('role', 'Роль', ['required', 'in:customer,freelancer'])
          ->field('agree', 'Согласие с правилами', ['required']);
        if (!Captcha::verify($_POST['captcha'] ?? null)) {
            $v->addError('captcha', 'Неверный код с картинки.');
        }
        if ($v->fails()) {
            $this->backWithErrors('/register', $v->errors());
        }

        $data = $v->validated();
        $id = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => (string) $_POST['password'],
            'role'     => $data['role'],
        ]);
        Auth::login(User::find($id));
        Session::flash('success', 'Добро пожаловать в SafeTask! Регистрация прошла успешно.');
        redirect('/dashboard');
    }

    /**
     * Форма входа (CAPTCHA показывается после нескольких неудачных попыток).
     *
     * @return void
     */
    public function showLogin(): void
    {
        $this->view('auth/login', [
            'title'       => 'Вход',
            'needCaptcha' => (bool) Session::get('_login_captcha', false),
        ]);
    }

    /**
     * Обработка входа с ограничением числа попыток.
     *
     * @return void
     */
    public function login(): void
    {
        $email = mb_strtolower($this->input('email'));
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $attempts = LoginAttempt::recentCount($email, $ip);

        if ($attempts >= (int) config('security.max_login_attempts')) {
            Session::flash('error', sprintf(
                'Слишком много неудачных попыток входа. Повторите через %d минут или восстановите пароль.',
                config('security.lockout_minutes')
            ));
            redirect('/login');
        }
        if ($attempts >= (int) config('security.captcha_after_failures') && !Captcha::verify($_POST['captcha'] ?? null)) {
            Session::set('_login_captcha', true);
            $this->backWithErrors('/login', ['captcha' => 'Введите код с картинки.']);
        }

        $v = new Validator($_POST);
        $v->field('email', 'E-mail', ['required', 'email'])->field('password', 'Пароль', ['required']);
        if ($v->fails()) {
            $this->backWithErrors('/login', $v->errors());
        }

        $user = User::findByEmail($email);
        $valid = $user !== null ? User::verifyPassword($user, $password) : password_verify($password, self::DUMMY_HASH);
        if (!$valid) {
            LoginAttempt::record($email, $ip);
            if ($attempts + 1 >= (int) config('security.captcha_after_failures')) {
                Session::set('_login_captcha', true);
            }
            Session::withErrors(['password' => 'Неверный e-mail или пароль.'], $_POST);
            redirect('/login');
        }
        if ((int) $user['is_blocked'] === 1) {
            Session::flash('error', 'Учётная запись заблокирована администратором.');
            redirect('/login');
        }

        LoginAttempt::clear($email);
        Session::remove('_login_captcha');
        $intended = Session::get('_intended');
        Session::remove('_intended');
        Auth::login($user);
        Session::flash('success', 'Вы вошли как ' . $user['name'] . '.');

        $base = base_path_url();
        if (is_string($intended) && str_starts_with($intended, $base . '/') && !str_starts_with($intended, '//')) {
            header('Location: ' . $intended, true, 302);
            exit;
        }
        redirect($user['role'] === 'admin' ? '/admin' : '/dashboard');
    }

    /**
     * Выход из системы (только POST с CSRF-токеном — выход нельзя вызвать чужой ссылкой).
     *
     * @return void
     */
    public function logout(): void
    {
        Auth::logout();
        Session::flash('info', 'Вы вышли из системы.');
        redirect('/');
    }

    /**
     * PNG-изображение CAPTCHA.
     *
     * @return void
     */
    public function captcha(): void
    {
        Captcha::output();
    }
}
