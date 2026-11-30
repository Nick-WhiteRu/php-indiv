<?php
/**
 * Таблица маршрутов приложения: путь → контроллер и фильтры доступа.
 *
 * @var \App\Core\Router $router
 */

declare(strict_types=1);

use App\Controllers\Admin;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\DealController;
use App\Controllers\DevMailController;
use App\Controllers\HomeController;
use App\Controllers\PasswordController;
use App\Controllers\ProfileController;
use App\Controllers\ProposalController;
use App\Controllers\TaskController;
use App\Controllers\WalletController;

// ---------- Общедоступная часть ----------
$router->get('/', [HomeController::class, 'index']);
$router->get('/how-it-works', [HomeController::class, 'howItWorks']);
$router->get('/tasks', [TaskController::class, 'index']);
$router->get('/tasks/{id}', [TaskController::class, 'show']);
$router->get('/users/{id}', [ProfileController::class, 'show']);
$router->get('/captcha', [AuthController::class, 'captcha']);
$router->get('/dev/mail', [DevMailController::class, 'index']);

// ---------- Гости: регистрация, вход, восстановление пароля ----------
$router->get('/register', [AuthController::class, 'showRegister'], ['guest']);
$router->post('/register', [AuthController::class, 'register'], ['guest']);
$router->get('/login', [AuthController::class, 'showLogin'], ['guest']);
$router->post('/login', [AuthController::class, 'login'], ['guest']);
$router->get('/forgot-password', [PasswordController::class, 'showForgot'], ['guest']);
$router->post('/forgot-password', [PasswordController::class, 'sendLink'], ['guest']);
$router->get('/reset-password', [PasswordController::class, 'showReset'], ['guest']);
$router->post('/reset-password', [PasswordController::class, 'reset'], ['guest']);

// ---------- Авторизованные пользователи ----------
$router->post('/logout', [AuthController::class, 'logout'], ['auth']);
$router->get('/dashboard', [DashboardController::class, 'index'], ['auth']);
$router->get('/profile', [ProfileController::class, 'edit'], ['auth']);
$router->post('/profile', [ProfileController::class, 'update'], ['auth']);
$router->post('/profile/password', [ProfileController::class, 'changePassword'], ['auth']);
$router->get('/wallet', [WalletController::class, 'index'], ['auth']);
$router->post('/wallet/deposit', [WalletController::class, 'deposit'], ['auth']);
$router->post('/wallet/withdraw', [WalletController::class, 'withdraw'], ['auth']);

// Задачи (заказчик)
$router->get('/tasks/create', [TaskController::class, 'create'], ['role:customer']);
$router->post('/tasks/create', [TaskController::class, 'store'], ['role:customer']);
$router->get('/tasks/{id}/edit', [TaskController::class, 'edit'], ['role:customer']);
$router->post('/tasks/{id}/edit', [TaskController::class, 'update'], ['role:customer']);
$router->post('/tasks/{id}/cancel', [TaskController::class, 'cancel'], ['role:customer']);

// Отклики
$router->post('/tasks/{id}/proposals', [ProposalController::class, 'store'], ['role:freelancer']);
$router->post('/proposals/{id}/withdraw', [ProposalController::class, 'withdraw'], ['role:freelancer']);
$router->post('/proposals/{id}/accept', [ProposalController::class, 'accept'], ['role:customer']);

// Безопасные сделки
$router->get('/deals', [DealController::class, 'index'], ['auth']);
$router->get('/deals/{id}', [DealController::class, 'show'], ['auth']);
$router->post('/deals/{id}/submit', [DealController::class, 'submit'], ['role:freelancer']);
$router->post('/deals/{id}/cancel', [DealController::class, 'cancel'], ['role:freelancer']);
$router->post('/deals/{id}/approve', [DealController::class, 'approve'], ['role:customer']);
$router->post('/deals/{id}/revision', [DealController::class, 'revision'], ['role:customer']);
$router->post('/deals/{id}/review', [DealController::class, 'review'], ['role:customer']);
$router->post('/deals/{id}/dispute', [DealController::class, 'dispute'], ['role:customer,freelancer']);
$router->post('/deals/{id}/message', [DealController::class, 'message'], ['auth']);

// ---------- Администратор ----------
$router->get('/admin', [Admin\AdminDashboardController::class, 'index'], ['admin']);
$router->get('/admin/users', [Admin\UserController::class, 'index'], ['admin']);
$router->get('/admin/users/create', [Admin\UserController::class, 'create'], ['admin']);
$router->post('/admin/users/create', [Admin\UserController::class, 'store'], ['admin']);
$router->get('/admin/users/{id}/edit', [Admin\UserController::class, 'edit'], ['admin']);
$router->post('/admin/users/{id}/edit', [Admin\UserController::class, 'update'], ['admin']);
$router->post('/admin/users/{id}/block', [Admin\UserController::class, 'toggleBlock'], ['admin']);
$router->post('/admin/users/{id}/delete', [Admin\UserController::class, 'delete'], ['admin']);
$router->get('/admin/tasks', [Admin\TaskController::class, 'index'], ['admin']);
$router->get('/admin/tasks/{id}/edit', [Admin\TaskController::class, 'edit'], ['admin']);
$router->post('/admin/tasks/{id}/edit', [Admin\TaskController::class, 'update'], ['admin']);
$router->post('/admin/tasks/{id}/delete', [Admin\TaskController::class, 'delete'], ['admin']);
$router->get('/admin/categories', [Admin\CategoryController::class, 'index'], ['admin']);
$router->post('/admin/categories', [Admin\CategoryController::class, 'store'], ['admin']);
$router->get('/admin/categories/{id}/edit', [Admin\CategoryController::class, 'edit'], ['admin']);
$router->post('/admin/categories/{id}/edit', [Admin\CategoryController::class, 'update'], ['admin']);
$router->post('/admin/categories/{id}/delete', [Admin\CategoryController::class, 'delete'], ['admin']);
$router->get('/admin/deals', [Admin\DealController::class, 'index'], ['admin']);
$router->post('/admin/deals/{id}/resolve', [Admin\DealController::class, 'resolve'], ['admin']);
$router->get('/admin/transactions', [Admin\DealController::class, 'transactions'], ['admin']);
