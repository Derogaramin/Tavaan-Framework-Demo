<?php

declare(strict_types=1);

namespace Tavaan\Ecosystem\Modules;

use Tavaan\Ecosystem\Module;

/**
 * ماژول Tavaan Blog — نمونهٔ ماژول مدیریت محتوای اکوسیستم.
 */
final class BlogModule implements Module
{
    private bool $booted = false;

    public function id(): string
    {
        return 'blog';
    }

    public function name(): string
    {
        return 'Tavaan Blog';
    }

    public function version(): string
    {
        return '1.0.0';
    }

    public function boot(): void
    {
        $this->booted = true;
    }

    public function isBooted(): bool
    {
        return $this->booted;
    }

    /** @return array{type:string, payload:array<string, mixed>} */
    public function postPublished(int $postId, string $title): array
    {
        return ['type' => 'blog.post.published', 'payload' => ['id' => $postId, 'title' => $title]];
    }
}
