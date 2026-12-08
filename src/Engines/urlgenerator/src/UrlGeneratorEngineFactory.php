<?php

declare(strict_types=1);

namespace Tavaan\Engines\UrlGenerator;

use Tavaan\Engines\Router\RouterEngine;

/**
 * کارخانهٔ موتور مولد نشانی.
 *
 * وابستگی واقعی تزریق می‌شود: RouterEngine (منبع الگو/پارامتر مسیرها).
 * هیچ‌سازی بدون آرگومان مجاز نیست (رفع TypeError کارخانهٔ صفرآرگومان).
 */
final class UrlGeneratorEngineFactory
{
    public static function create(RouterEngine $router): UrlGeneratorEngine
    {
        return new UrlGeneratorEngine($router);
    }
}
