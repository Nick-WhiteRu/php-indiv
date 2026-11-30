<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\Category;
use App\Models\Task;
use App\Models\User;

/**
 * Общедоступные страницы: главная и «Как работает безопасная сделка».
 */
final class HomeController extends Controller
{
    /**
     * Главная страница: статистика площадки, категории, свежие задачи и лучшие исполнители —
     * все блоки формируются из базы данных.
     *
     * @return void
     */
    public function index(): void
    {
        $stats = [
            'open_tasks'  => Task::countByStatus('open'),
            'freelancers' => User::countByRole('freelancer'),
            'completed'   => (int) Database::value("SELECT COUNT(*) FROM deals WHERE status = 'completed'"),
            'paid_out'    => (int) Database::value("SELECT COALESCE(SUM(amount - fee), 0) FROM deals WHERE status = 'completed'"),
        ];

        $this->view('home/index', [
            'title'       => 'Биржа микрозадач и фриланс-заказов',
            'stats'       => $stats,
            'categories'  => Category::withCounts(),
            'latestTasks' => Task::latestOpen(6),
            'topFreelancers' => User::topFreelancers(4),
        ]);
    }

    /**
     * Страница с описанием механизма безопасной сделки.
     *
     * @return void
     */
    public function howItWorks(): void
    {
        $this->view('home/how', [
            'title'      => 'Как работает безопасная сделка',
            'feePercent' => (int) config('app.fee_percent'),
        ]);
    }
}
