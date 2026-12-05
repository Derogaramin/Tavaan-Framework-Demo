<?php

declare(strict_types=1);

namespace Tavaan\Modules\Blog\Repository;

use Tavaan\Modules\Blog\Domain\BlogEntity;
use Tavaan\Modules\Blog\Domain\BlogStatus;
use Tavaan\Modules\Blog\Exceptions\BlogException;

/**
 * مخزن نوشته‌های وبلاگ — درون‌حافظه‌ای برای demo و تست قطعی.
 *
 * شناسهٔ عددی خودافزایشنده (برخلاف cms که UUID است) چون نوشته‌های وبلاگ
 * مرتب و متوالی‌اند. در نسخهٔ تولید، پشت همین قرارداد ORM قرار می‌گیرد.
 */
final class BlogRepository
{
    /** @var array<int, BlogEntity> */
    private array $posts = [];
    private int $seq = 0;

    public function nextId(): int
    {
        return ++$this->seq;
    }

    public function save(BlogEntity $post): BlogEntity
    {
        $this->posts[$post->id] = $post;

        return $post;
    }

    public function find(int $id): BlogEntity
    {
        if (!isset($this->posts[$id])) {
            BlogException::raise("نوشته یافت نشد: {$id}", ['id' => $id]);
        }

        return $this->posts[$id];
    }

    public function exists(int $id): bool
    {
        return isset($this->posts[$id]);
    }

    public function delete(int $id): void
    {
        unset($this->posts[$id]);
    }

    public function count(): int
    {
        return count($this->posts);
    }

    /** @return list<BlogEntity> */
    public function all(): array
    {
        return array_values($this->posts);
    }

    /** @return list<BlogEntity> */
    public function findByStatus(BlogStatus $status): array
    {
        return array_values(array_filter(
            $this->posts,
            static fn (BlogEntity $p): bool => $p->status === $status,
        ));
    }

    public function findBySlug(string $slug): ?BlogEntity
    {
        foreach ($this->posts as $p) {
            if ($p->slug === $slug) {
                return $p;
            }
        }

        return null;
    }
}
