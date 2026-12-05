<?php

declare(strict_types=1);

namespace Tavaan\Plugins\RouterAttributeScanner;

use Tavaan\Engines\Presentation\RouterEngine;

/**
 * ثبت‌کنندهٔ مسیرها (فاز ۲ نقشه‌راه) — پل میان RouterEngine و کشف اعلانی.
 *
 * مسیرهای اولیهٔ عمومی و حداقلی را ثبت می‌کند و می‌تواند مسیرهای اعلانی
 * (#[Route]) را از کنترلرها به RouterEngine تغذیه کند. تطبیق و پخش را
 * RouterEngine انجام می‌دهد (پارامتر {slug} و ...).
 */
final class RouteRegistrar
{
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
     * ثبت مسیرهای اولیهٔ عمومی و حداقلی پروژهٔ نمایشی Tavaan.
     *
     *  - GET /               → home
     *  - GET /posts          → posts.index
     *  - GET /posts/{slug}   → posts.show
     *  - GET /about          → about
     *  - GET /admin          → admin.dashboard
     */
    public function registerDefaults(): void
    {
        $this->router->add('GET', '/', 'home');
        $this->router->add('GET', '/posts', 'posts.index');
        $this->router->add('GET', '/posts/{slug}', 'posts.show');
        $this->router->add('GET', '/about', 'about');
        $this->router->add('GET', '/admin', 'admin.dashboard');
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
            $this->router->add($def->method, $def->path, $def->handlerClass . '::' . $def->handlerMethod);
            $added++;
        }

        return $added;
    }

    public function routeCount(): int
    {
        return $this->router->routeCount();
    }
}
