<?php

declare(strict_types=1);

namespace Tavaan\Plugins\RouterAttributeScanner;

use Tavaan\Engines\Router\RouterEngine;

/**
 * ثبت‌کنندهٔ مسیرها (فاز ۲ نقشه‌راه) — پل میان RouterEngine و کشف اعلانی.
 *
 * مسیرهای اولیهٔ عمومی را ثبت می‌کند، مسیرهای اعلانی (#[Route]) را از کنترلرها
 * تغذیه می‌کند، و فهرست مسیرهای ثبت‌شده را برای رابط گرافیکی (/routes) پدیدن می‌سازد.
 */
final class RouteRegistrar
{
    /** @var list<array{method:string, path:string, name:string}> */
    private array $registered = [];

    public function __construct(
        private RouterEngine $router,
        private ?RouteScanner $scanner = null,
    ) {
    }

    public function router(): RouterEngine
    {
        return $this->router;
    }

    /**
     * ثبت مسیرهای اولیهٔ عمومی پروژهٔ نمایشی Tavaan.
     *
     *  - GET /             → home
     *  - GET /posts        → posts.index
     *  - GET /posts/{slug} → posts.show
     *  - GET /about        → about
     *  - GET /admin        → admin.dashboard (پنل اجزای ششگانه)
     *  - GET /routes       → routes.list (فهرست همهٔ مسیرها با پیوند زنده)
     */
    public function registerDefaults(): void
    {
        $this->add('GET', '/', 'home');
        $this->add('GET', '/posts', 'posts.index');
        $this->add('GET', '/posts/{slug}', 'posts.show');
        $this->add('GET', '/about', 'about');
        $this->add('GET', '/admin', 'admin.dashboard');
        $this->add('GET', '/routes', 'routes.list');
    }

    private function add(string $method, string $pattern, string $name): void
    {
        $this->router->add($method, $pattern, $name);
        $this->registered[] = ['method' => strtoupper($method), 'path' => $pattern, 'name' => $name];
    }

    /**
     * ثبت مسیرها از ویژگی‌های #[Route] کنترلرها.
     *
     * @param list<class-string> $controllers
     * @return int تعداد مسیرهای ثبت‌شده
     */
    public function registerFromAttributes(array $controllers): int
    {
        if ($this->scanner === null) {
            return 0;
        }
        $added = 0;
        foreach ($this->scanner->scan($controllers) as $def) {
            $this->add($def->method, $def->path, $def->handlerClass . '::' . $def->handlerMethod);
            $added++;
        }

        return $added;
    }

    public function routeCount(): int
    {
        return $this->router->routeCount();
    }

    /** @return list<array{method:string, path:string, name:string}> */
    public function registeredRoutes(): array
    {
        return $this->registered;
    }
}
