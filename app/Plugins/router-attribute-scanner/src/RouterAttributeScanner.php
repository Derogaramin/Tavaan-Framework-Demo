<?php

declare(strict_types=1);

namespace Tavaan\Plugins\RouterAttributeScanner;

use Tavaan\Core\Contracts\LifecycleContract;
use Tavaan\Core\Contracts\Manifest;
use Tavaan\Core\Contracts\PluginContract;
use Tavaan\Engines\Presentation\RouterEngine;
use Tavaan\Plugins\RouterAttributeScanner\Attribute\Route;

/**
 * افزونهٔ پویشگر مسیر مبتنی بر ویژگی — هویت کشف مسیرهای اعلانی Tavaan.
 *
 * یک RouteScanner (با ReflectionAttribute روی ویژگی #[Route]) را در خود جای
 * می‌دهد. در فاز ۴، خروجی scan() به RouterEngine::addRoute تغذیه می‌شود.
 */
final class RouterAttributeScanner implements PluginContract, RouterAttributeScannerContract
{
    private string $state = LifecycleContract::STATE_NEW;
    private RouteScanner $scanner;

    public function __construct()
    {
        $this->scanner = new RouteScanner(Route::class);
    }

    public function register(): void
    {
        $this->state = LifecycleContract::STATE_REGISTERED;
    }

    public function boot(): void
    {
        $this->state = LifecycleContract::STATE_BOOTED;
    }

    public function shutdown(): void
    {
        $this->state = LifecycleContract::STATE_SHUTDOWN;
    }

    public function state(): string
    {
        return $this->state;
    }

    public function isHealthy(): bool
    {
        return $this->state === LifecycleContract::STATE_BOOTED;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'plugin.router-attribute-scanner',
            version: '0.2.0',
            name: 'RouterAttributeScanner',
            persianName: 'پویشگر مسیر مبتنی بر ویژگی',
        );
    }

    public function scanner(): RouteScanner
    {
        return $this->scanner;
    }

    /**
     * @param list<class-string> $classes
     * @return list<RouteDefinition>
     */
    public function scan(array $classes): array
    {
        return $this->scanner->scan($classes);
    }

    /**
     * ساخت یک ثبت‌کنندهٔ مسیر (فاز ۲) با یک RouterEngine آماده و پویشگر این افزونه.
     */
    public function registrar(): RouteRegistrar
    {
        $router = new RouterEngine();
        $router->register();
        $router->boot();

        return new RouteRegistrar($router, $this->scanner);
    }
}
