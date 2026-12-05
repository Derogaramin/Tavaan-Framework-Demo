<?php

declare(strict_types=1);

namespace Tavaan\Modules\Blog;

use Tavaan\Core\Contracts\LifecycleContract;
use Tavaan\Core\Contracts\Manifest;
use Tavaan\Core\Contracts\ModuleContract;
use Tavaan\Modules\Blog\Application\BlogUseCase;
use Tavaan\Modules\Blog\Domain\BlogEntity;
use Tavaan\Modules\Blog\Repository\BlogRepository;

/**
 * ماژول وبلاگ — هویت مدیریت نوشته‌های Tavaan.
 *
 * یک مورداستفادهٔ BlogUseCase (CRUD + چرخهٔ انتشار) را در خود جای می‌دهد که
 * روی مخزن درون‌حافظه‌ای BlogRepository عمل می‌کند. در فاز ۴ به مخزن محتوای
 * کیت CMS متصل می‌شود.
 */
final class Blog implements ModuleContract, BlogContract
{
    private string $state = LifecycleContract::STATE_NEW;
    private BlogUseCase $useCase;

    public function __construct(private readonly ?\Closure $clock = null)
    {
        $this->useCase = new BlogUseCase(new BlogRepository(), $this->clock);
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
            id: 'module.blog',
            version: '0.2.0',
            name: 'Blog',
            persianName: 'ماژول وبلاگ',
        );
    }

    public function useCase(): BlogUseCase
    {
        return $this->useCase;
    }

    public function createPost(string $title, string $body, string $author = 'system'): BlogEntity
    {
        return $this->useCase->create($title, $body, $author);
    }

    public function publishPost(int $id): BlogEntity
    {
        return $this->useCase->publish($id);
    }

    public function deletePost(int $id): void
    {
        $this->useCase->delete($id);
    }

    public function updatePostTitle(int $id, string $title): BlogEntity
    {
        return $this->useCase->updateTitle($id, $title);
    }
}
