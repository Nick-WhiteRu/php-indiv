<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\Category;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\Task;
use App\Models\User;
use App\Services\EscrowService;

/**
 * Установщик базы данных: создаёт таблицы по схеме выбранной СУБД и
 * наполняет их демонстрационными данными через те же модели и сервисы,
 * которыми пользуется приложение (баланс и журнал операций согласованы).
 */
final class Installer
{
    /**
     * Полная установка.
     *
     * @param bool $withDemo Заполнить ли базу демо-данными.
     * @return void
     */
    public function run(bool $withDemo = true): void
    {
        $this->createDatabaseIfNeeded();
        $this->createSchema();
        $withDemo ? $this->seedDemo() : $this->seedMinimal();
    }

    /**
     * Для MySQL создаёт базу данных, если её ещё нет; для SQLite — каталог файла.
     *
     * @return void
     */
    private function createDatabaseIfNeeded(): void
    {
        if (Database::driver() === 'sqlite') {
            $dir = dirname((string) config('db.sqlite_path'));
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            return;
        }
        $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', config('db.host'), config('db.port'));
        $pdo = new PDO($dsn, (string) config('db.username'), (string) config('db.password'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $name = str_replace('`', '', (string) config('db.database'));
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        Database::reset();
    }

    /**
     * Выполняет SQL-файл схемы, разбивая его на отдельные запросы.
     *
     * @return void
     */
    private function createSchema(): void
    {
        $sql = (string) file_get_contents(__DIR__ . '/schema.' . Database::driver() . '.sql');
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);
        foreach (preg_split('/;\s*(\r?\n|$)/', $sql) as $statement) {
            if (trim($statement) !== '') {
                Database::connection()->exec($statement);
            }
        }
    }

    /**
     * Только категории и учётная запись администратора (для «чистой» установки).
     *
     * @return void
     */
    private function seedMinimal(): void
    {
        foreach ($this->categories() as [$name, $description]) {
            Category::create($name, $description);
        }
        User::create(['name' => 'Администратор', 'email' => 'admin@safetask.local', 'password' => 'Admin123!', 'role' => 'admin']);
    }

    /**
     * Демонстрационный набор: пользователи всех ролей, задачи, отклики и сделки во всех статусах.
     *
     * @return void
     */
    private function seedDemo(): void
    {
        $cat = [];
        foreach ($this->categories() as [$name, $description]) {
            $cat[$name] = Category::create($name, $description);
        }

        $u = static fn (string $name, string $email, string $password, string $role, string $skills = '', string $about = ''): int =>
            User::create(compact('name', 'email', 'password', 'role', 'skills', 'about'));

        $admin = $u('Администратор', 'admin@safetask.local', 'Admin123!', 'admin');
        $anna = $u('Анна Смирнова', 'customer@safetask.local', 'Customer123!', 'customer', '', 'Владелица интернет-магазина товаров для дома.');
        $ivan = $u('Иван Петров', 'ivan@safetask.local', 'Customer123!', 'customer', '', 'Руковожу небольшим маркетинговым агентством.');
        $dmitry = $u('Дмитрий Козлов', 'freelancer@safetask.local', 'Freelancer123!', 'freelancer',
            'PHP, MySQL, Laravel, JavaScript', 'Full-stack разработчик, 6 лет опыта. Делаю сайты и интеграции.');
        $olga = $u('Ольга Новикова', 'olga@safetask.local', 'Freelancer123!', 'freelancer',
            'Figma, UI/UX, иллюстрация', 'Дизайнер интерфейсов. Люблю аккуратные и понятные макеты.');
        $sergey = $u('Сергей Волков', 'sergey@safetask.local', 'Freelancer123!', 'freelancer',
            'копирайтинг, SEO, переводы EN', 'Пишу продающие тексты и статьи, перевожу с английского.');
        unset($admin);

        $escrow = new EscrowService();
        $escrow->deposit($anna, 5_000_000);  // 50 000 ₽
        $escrow->deposit($ivan, 3_000_000);  // 30 000 ₽

        $task = static function (int $customer, int $category, string $title, string $description, string $type, int $budgetRub, int $days, bool $urgent, string $skills, int $ageDays): int {
            $id = Task::create($customer, [
                'category_id' => $category, 'title' => $title, 'description' => $description, 'task_type' => $type,
                'budget' => (string) $budgetRub, 'deadline' => date('Y-m-d', strtotime("+$days days")),
                'is_urgent' => $urgent, 'skills' => $skills,
            ]);
            $created = date('Y-m-d H:i:s', time() - $ageDays * 86400 - random_int(0, 3600));
            Task::update($id, ['created_at' => $created]);
            return $id;
        };

        // --- Открытые задачи для каталога и поиска ---
        $t1 = $task($anna, $cat['Веб-разработка'], 'Доработать корзину интернет-магазина на PHP',
            'Нужно добавить в корзину промокоды и пересчёт стоимости доставки. Магазин написан на чистом PHP 8 с MySQL. Код аккуратный, есть доступ к тестовому серверу.',
            'project', 15000, 14, false, 'PHP, MySQL', 2);
        $t2 = $task($anna, $cat['Дизайн'], 'Нарисовать 5 баннеров для распродажи',
            'Требуются баннеры для главной страницы и соцсетей в едином стиле: 1200x400 и 1080x1080. Фирменные цвета и логотип предоставлю.',
            'micro', 3500, 5, true, 'Figma, Photoshop', 1);
        $task($ivan, $cat['Тексты и переводы'], 'Перевести инструкцию к товару с английского',
            'Инструкция на 4 страницы к бытовому прибору. Нужен грамотный технический перевод на русский язык с сохранением структуры документа.',
            'micro', 1200, 3, false, 'переводы EN', 0);
        $task($ivan, $cat['SEO и маркетинг'], 'Составить семантическое ядро для сайта агентства',
            'Сайт маркетингового агентства, около 20 страниц услуг. Нужно ядро запросов с кластеризацией и рекомендациями по структуре.',
            'project', 8000, 10, false, 'SEO, Key Collector', 3);
        $task($anna, $cat['Микрозадачи'], 'Протестировать оформление заказа на мобильном',
            'Пройти сценарий заказа на iOS и Android, записать найденные ошибки в таблицу со скриншотами. Работа займёт около часа.',
            'micro', 600, 2, true, 'тестирование', 0);
        $task($ivan, $cat['Мобильные приложения'], 'Собрать прототип приложения для записи к мастеру',
            'Нужен кликабельный прототип мобильного приложения: выбор услуги, мастера, времени, личный кабинет клиента. Платформа не важна.',
            'project', 25000, 21, false, 'Flutter, Figma', 4);
        $task($anna, $cat['Администрирование'], 'Настроить резервное копирование сайта',
            'VPS на Ubuntu 22.04, сайт на nginx + PHP-FPM + MySQL. Нужно ежедневное резервное копирование файлов и базы в облако с ротацией.',
            'micro', 2500, 4, false, 'Linux, bash', 5);
        $task($ivan, $cat['Тексты и переводы'], 'Написать 3 статьи для блога о маркетинге',
            'Темы согласуем. Объём каждой статьи около 6000 знаков, уникальность от 90%, оформление с подзаголовками и списками.',
            'project', 4500, 9, false, 'копирайтинг', 6);

        // Отклики на открытые задачи
        Proposal::create($t1, $dmitry, 1_400_000, 10, 'Добрый день! Делал похожий функционал промокодов для трёх магазинов. Готов начать сегодня, срок 10 дней.');
        Proposal::create($t2, $olga, 350_000, 3, 'Здравствуйте! Подготовлю баннеры за 3 дня, покажу два варианта концепции на выбор. Портфолио в профиле.');

        // --- Сделка «В работе» ---
        $t = $task($anna, $cat['Веб-разработка'], 'Подключить онлайн-оплату к сайту',
            'Нужно подключить платёжный модуль к сайту на PHP: страница оплаты, обработка уведомлений об оплате, смена статуса заказа.',
            'project', 12000, 12, false, 'PHP, API', 8);
        $p = Proposal::create($t, $dmitry, 1_150_000, 7, 'Подключал платёжные системы много раз, сделаю с обработкой уведомлений и логированием.');
        Proposal::create($t, $sergey, 1_200_000, 9, 'Могу взяться, есть опыт работы с API платёжных сервисов.');
        $escrow->acceptProposal($p, $anna);

        // --- Сделка «На проверке» ---
        $t = $task($ivan, $cat['Дизайн'], 'Разработать логотип для кофейни',
            'Небольшая кофейня у метро. Нужен простой и запоминающийся логотип, 3 варианта на выбор и итоговые файлы в векторе.',
            'micro', 5000, 7, false, 'логотипы, Illustrator', 9);
        $p = Proposal::create($t, $olga, 480_000, 5, 'Предложу три концепции в разных стилях, итоговые файлы в SVG, PDF и PNG.');
        $deal = $escrow->acceptProposal($p, $ivan);
        $escrow->submitWork($deal, $olga, 'Готовые варианты логотипа и итоговые файлы: https://disk.example.com/coffee-logo (SVG, PDF, PNG).');

        // --- Завершённые сделки с отзывами ---
        $t = $task($anna, $cat['Тексты и переводы'], 'Написать описания для 20 товаров каталога',
            'Короткие продающие описания товаров для дома, по 500–700 знаков, с ключевыми словами. Список товаров и характеристики пришлю.',
            'micro', 3000, 6, false, 'копирайтинг', 15);
        $p = Proposal::create($t, $sergey, 300_000, 4, 'Напишу живые тексты без воды, учту ключевые слова. Пример пришлю после выбора.');
        $deal = $escrow->acceptProposal($p, $anna);
        $escrow->submitWork($deal, $sergey, 'Описания всех 20 товаров в документе: https://docs.example.com/descriptions');
        $escrow->approve($deal, $anna);
        Review::create($deal, $anna, $sergey, 5, 'Отличные тексты, сдал раньше срока. Рекомендую!');

        $t = $task($ivan, $cat['Веб-разработка'], 'Исправить ошибки вёрстки лендинга',
            'На лендинге съезжают блоки на мобильных устройствах и не работает форма обратной связи. Нужно исправить и протестировать.',
            'micro', 2000, 3, true, 'HTML, CSS, JavaScript', 12);
        $p = Proposal::create($t, $dmitry, 200_000, 2, 'Исправлю за 1–2 дня, проверю на популярных устройствах.');
        $deal = $escrow->acceptProposal($p, $ivan);
        $escrow->submitWork($deal, $dmitry, 'Исправления выложены на сервер, форма работает, проверено на iOS/Android.');
        $escrow->approve($deal, $ivan);
        Review::create($deal, $ivan, $dmitry, 5, 'Быстро и качественно, всё работает. Обращусь ещё.');

        // --- Сделка в арбитраже ---
        $t = $task($anna, $cat['SEO и маркетинг'], 'Настроить рекламную кампанию в поиске',
            'Нужно настроить поисковую рекламную кампанию для интернет-магазина: подбор ключевых слов, объявления, минус-слова и аналитика.',
            'project', 7000, 8, false, 'контекстная реклама', 10);
        $p = Proposal::create($t, $sergey, 650_000, 6, 'Настрою кампанию, подготовлю объявления и отчёт по ключевым словам.');
        $deal = $escrow->acceptProposal($p, $anna);
        $escrow->submitWork($deal, $sergey, 'Кампания настроена, отчёт приложен: https://docs.example.com/ads-report');
        $escrow->openDispute($deal, $anna, 'Кампания настроена не полностью: нет минус-слов и аналитики, о которых договаривались в задаче.');
    }

    /**
     * @return array<int, array{0: string, 1: string}> Стандартные категории.
     */
    private function categories(): array
    {
        return [
            ['Веб-разработка', 'Сайты, интернет-магазины, доработки и интеграции'],
            ['Дизайн', 'Логотипы, баннеры, интерфейсы, иллюстрации'],
            ['Тексты и переводы', 'Копирайтинг, статьи, описания товаров, переводы'],
            ['SEO и маркетинг', 'Продвижение сайтов, реклама, SMM'],
            ['Микрозадачи', 'Небольшие поручения на 15–60 минут: тестирование, сбор данных'],
            ['Мобильные приложения', 'Разработка и прототипирование приложений для iOS и Android'],
            ['Администрирование', 'Настройка серверов, хостинга, резервного копирования'],
        ];
    }
}
