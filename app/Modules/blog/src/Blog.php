<?php

declare(strict_types=1);

namespace Tavaan\Modules\Blog;

use Tavaan\Core\Contracts\ModuleContract;
use Tavaan\Core\Contracts\LifecycleContract;
use Tavaan\Core\Contracts\Manifest;

final class Blog implements ModuleContract
{
    private string $state = LifecycleContract::STATE_NEW;

    public function register(): void { $this->state = LifecycleContract::STATE_REGISTERED; }
    public function boot(): void { $this->state = LifecycleContract::STATE_BOOTED; }
    public function shutdown(): void { $this->state = LifecycleContract::STATE_SHUTDOWN; }
    public function state(): string { return $this->state; }
    public function isHealthy(): bool { return $this->state === LifecycleContract::STATE_BOOTED; }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'module.blog', version: '0.1.0', name: 'Blog');
    }
}
