<?php

declare(strict_types=1);

namespace Tavaan\Plugins\RouterAttributeScanner;

use Tavaan\Core\Contracts\PluginContract;
use Tavaan\Core\Contracts\LifecycleContract;
use Tavaan\Core\Contracts\Manifest;

final class RouterAttributeScanner implements PluginContract
{
    private string $state = LifecycleContract::STATE_NEW;

    public function register(): void { $this->state = LifecycleContract::STATE_REGISTERED; }
    public function boot(): void { $this->state = LifecycleContract::STATE_BOOTED; }
    public function shutdown(): void { $this->state = LifecycleContract::STATE_SHUTDOWN; }
    public function state(): string { return $this->state; }
    public function isHealthy(): bool { return $this->state === LifecycleContract::STATE_BOOTED; }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'plugin.router-attribute-scanner', version: '0.1.0', name: 'RouterAttributeScanner');
    }
}
