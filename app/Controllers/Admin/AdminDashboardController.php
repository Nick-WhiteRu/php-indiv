<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Models\Deal;
use App\Models\Task;

/**
 * Панель администратора: ключевые показатели площадки.
 */
final class AdminDashboardController extends Controller
{
    /**
     * Сводная статистика и последние регистрации.
     *
     * @return void
     */
    public function index(): void
    {
        $this->view('admin/dashboard', [
            'title' => 'Панель администратора',
            'users' => Database::fetch(
                "SELECT COUNT(*) AS total,
                        SUM(CASE WHEN role = 'customer' THEN 1 ELSE 0 END) AS customers,
                        SUM(CASE WHEN role = 'freelancer' THEN 1 ELSE 0 END) AS freelancers,
                        SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) AS admins,
                        SUM(CASE WHEN is_blocked = 1 THEN 1 ELSE 0 END) AS blocked
                 FROM users"
            ),
            'tasks' => [
                'open'        => Task::countByStatus('open'),
                'in_progress' => Task::countByStatus('in_progress'),
                'completed'   => Task::countByStatus('completed'),
                'cancelled'   => Task::countByStatus('cancelled'),
            ],
            'deals'       => Deal::stats(),
            'disputes'    => Deal::adminList('disputed'),
            'recentUsers' => Database::fetchAll('SELECT id, name, email, role, created_at FROM users ORDER BY id DESC LIMIT 5'),
        ]);
    }
}
