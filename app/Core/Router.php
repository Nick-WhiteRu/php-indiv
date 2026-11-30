<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Маршрутизатор: сопоставляет метод и путь запроса с действием контроллера,
 * проверяет CSRF-токен для POST и применяет фильтры доступа (middleware).
 *
 * Поддерживаемые фильтры: auth, guest, admin, role:customer, role:freelancer.
 */
final class Router
{
    /** @var array<int, array{method: string, pattern: string, handler: array{0: class-string, 1: string}, middleware: string[]}> */
    private array $routes = [];

    /**
     * Регистрирует GET-маршрут.
     *
     * @param string                          $path       Шаблон пути, например "/tasks/{id}".
     * @param array{0: class-string, 1: string} $handler   [Контроллер::class, 'метод'].
     * @param string[]                        $middleware Фильтры доступа.
     * @return void
     */
    public function get(string $path, array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    /**
     * Регистрирует POST-маршрут.
     *
     * @param string                          $path       Шаблон пути.
     * @param array{0: class-string, 1: string} $handler   [Контроллер::class, 'метод'].
     * @param string[]                        $middleware Фильтры доступа.
     * @return void
     */
    public function post(string $path, array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    /**
     * @param string   $method     HTTP-метод.
     * @param string   $path       Шаблон пути.
     * @param array{0: class-string, 1: string} $handler Обработчик.
     * @param string[] $middleware Фильтры.
     * @return void
     */
    private function add(string $method, string $path, array $handler, array $middleware): void
    {
        // {id} -> только цифры; это заодно отсекает попытки передать в параметр произвольный текст.
        $regex = preg_replace('#\{([a-z_]+)\}#', '(?P<$1>\d+)', $path);
        $this->routes[] = [
            'method'     => $method,
            'pattern'    => '#^' . $regex . '$#',
            'handler'    => $handler,
            'middleware' => $middleware,
        ];
    }

    /**
     * Находит маршрут и вызывает обработчик.
     *
     * @param string $method HTTP-метод запроса.
     * @param string $uri    REQUEST_URI.
     * @return void
     * @throws HttpException 404 — маршрут не найден, 405 — неверный метод, 403 — неверный CSRF-токен.
     */
    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $base = base_path_url();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        $path = '/' . trim($path, '/');
        if ($path === '/index.php') {
            $path = '/';
        }

        $methodAllowed = false;
        foreach ($this->routes as $route) {
            if (!preg_match($route['pattern'], $path, $matches)) {
                continue;
            }
            if ($route['method'] !== $method) {
                $methodAllowed = true;
                continue;
            }

            if ($method === 'POST' && !Csrf::verify($_POST['_csrf'] ?? null)) {
                throw new HttpException(403, 'Срок действия формы истёк или запрос подделан. Обновите страницу и повторите попытку.');
            }
            $this->applyMiddleware($route['middleware']);

            $params = array_map('intval', array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY));
            [$class, $action] = $route['handler'];
            (new $class())->$action(...array_values($params));
            return;
        }

        throw new HttpException($methodAllowed ? 405 : 404, $methodAllowed ? 'Метод не поддерживается.' : 'Страница не найдена.');
    }

    /**
     * Проверяет права доступа к маршруту.
     *
     * @param string[] $middleware Список фильтров.
     * @return void
     * @throws HttpException 403 при недостатке прав.
     */
    private function applyMiddleware(array $middleware): void
    {
        foreach ($middleware as $rule) {
            if ($rule === 'guest' && Auth::check()) {
                redirect('/dashboard');
            }
            if (in_array($rule, ['auth', 'admin'], true) || str_starts_with($rule, 'role:')) {
                if (!Auth::check()) {
                    Session::set('_intended', $_SERVER['REQUEST_METHOD'] === 'GET' ? ($_SERVER['REQUEST_URI'] ?? null) : null);
                    Session::flash('warning', 'Войдите в систему, чтобы продолжить.');
                    redirect('/login');
                }
            }
            if ($rule === 'admin' && !Auth::isAdmin()) {
                throw new HttpException(403, 'Раздел доступен только администраторам.');
            }
            if (str_starts_with($rule, 'role:')) {
                $roles = explode(',', substr($rule, 5));
                if (!Auth::hasRole(...$roles)) {
                    throw new HttpException(403, 'Это действие недоступно для вашей роли.');
                }
            }
        }
    }
}

