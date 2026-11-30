<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Captcha;
use App\Core\Controller;
use App\Core\Mailer;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Models\LoginAttempt;
use App\Models\PasswordReset;
use App\Models\User;

/**
 * Восстановление пароля по электронной почте.
 *
 * Схема: пользователь вводит e-mail → создаётся одноразовый токен на 1 час →
 * письмо со ссылкой → форма нового пароля → токен помечается использованным.
 */
final class PasswordController extends Controller
{
    /**
     * Форма запроса ссылки для сброса пароля.
     *
     * @return void
     */
    public function showForgot(): void
    {
        $this->view('auth/forgot', ['title' => 'Восстановление пароля']);
    }

    /**
     * Создаёт токен и отправляет письмо. Ответ одинаков для существующих и несуществующих
     * адресов — так злоумышленник не сможет узнать, зарегистрирован ли e-mail.
     *
     * @return void
     */
    public function sendLink(): void
    {
        $v = new Validator($_POST);
        $v->field('email', 'E-mail', ['required', 'email', 'max:120']);
        if (!Captcha::verify($_POST['captcha'] ?? null)) {
            $v->addError('captcha', 'Неверный код с картинки.');
        }
        if ($v->fails()) {
            $this->backWithErrors('/forgot-password', $v->errors());
        }

        $user = User::findByEmail($v->validated()['email']);
        if ($user !== null && (int) $user['is_blocked'] === 0) {
            $token = PasswordReset::create((int) $user['id']);
            $link = rtrim((string) config('app.url'), '/') . url('/reset-password', ['token' => $token]);
            $html = View::render('emails/reset', ['user' => $user, 'link' => $link], null);
            Mailer::send($user['email'], 'Восстановление пароля SafeTask', $html);
        }

        $message = 'Если адрес зарегистрирован, на него отправлено письмо со ссылкой для смены пароля. Ссылка действует 1 час.';
        if (config('app.debug') && config('mail.driver') === 'log') {
            $message .= ' Режим разработки: письмо можно открыть в разделе «Почта (dev)».';
        }
        Session::flash('success', $message);
        redirect('/login');
    }

    /**
     * Форма ввода нового пароля (по ссылке из письма).
     *
     * @return void
     */
    public function showReset(): void
    {
        $token = $this->query('token');
        if (PasswordReset::findValid($token) === null) {
            Session::flash('error', 'Ссылка для восстановления недействительна или устарела. Запросите новую.');
            redirect('/forgot-password');
        }
        $this->view('auth/reset', ['title' => 'Новый пароль', 'token' => $token]);
    }

    /**
     * Сохраняет новый пароль и аннулирует токен.
     *
     * @return void
     */
    public function reset(): void
    {
        $token = $this->input('token');
        $reset = PasswordReset::findValid($token);
        if ($reset === null) {
            Session::flash('error', 'Ссылка для восстановления недействительна или устарела. Запросите новую.');
            redirect('/forgot-password');
        }

        $v = new Validator($_POST);
        $v->field('password', 'Пароль', ['required', 'password', 'confirmed']);
        if ($v->fails()) {
            $this->backWithErrors('/reset-password', $v->errors(), ['token' => $token]);
        }

        $user = User::find((int) $reset['user_id']);
        User::updatePassword((int) $reset['user_id'], (string) $_POST['password']);
        PasswordReset::markUsed((int) $reset['id']);
        LoginAttempt::clear((string) $user['email']);
        Session::flash('success', 'Пароль изменён. Теперь вы можете войти с новым паролем.');
        redirect('/login');
    }
}
