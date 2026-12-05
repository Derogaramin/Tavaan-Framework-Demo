<?php

declare(strict_types=1);

namespace Tavaan\Modules\Blog\Application;

use Tavaan\Modules\Blog\Domain\BlogEntity;
use Tavaan\Modules\Blog\Domain\BlogStatus;
use Tavaan\Modules\Blog\Exceptions\BlogException;
use Tavaan\Modules\Blog\Repository\BlogRepository;

/**
 * مورداستفادهٔ وبلاگ — CRUD و چرخهٔ انتشار نوشته‌ها.
 *
 * ساعت قابل‌تزریق است (پیش‌فرض microtime) تا تست‌ها قطعی شوند.
 * انتقال‌های وضعیت غیرمجاز با استثنای Blog رد می‌شوند.
 */
final class BlogUseCase
{
    public function __construct(
        private BlogRepository $repository,
        private ?\Closure $clock = null,
    ) {
    }

    private function now(): float
    {
        return $this->clock !== null ? (float) ($this->clock)() : microtime(true);
    }

    public function create(string $title, string $body, string $author = 'system'): BlogEntity
    {
        $now = $this->now();
        $post = new BlogEntity(
            id: $this->repository->nextId(),
            title: $title,
            slug: BlogEntity::slugify($title),
            body: $body,
            excerpt: mb_substr($body, 0, 200),
            status: BlogStatus::Draft,
            author: $author,
            createdAt: $now,
            publishedAt: null,
            updatedAt: $now,
        );

        return $this->repository->save($post);
    }

    public function publish(int $id): BlogEntity
    {
        $post = $this->repository->find($id);
        $this->guard($post->status, BlogStatus::Published);

        return $this->repository->save($post->withStatus(BlogStatus::Published, $this->now()));
    }

    public function archive(int $id): BlogEntity
    {
        $post = $this->repository->find($id);
        $this->guard($post->status, BlogStatus::Archived);

        return $this->repository->save($post->withStatus(BlogStatus::Archived, $this->now()));
    }

    /** حذف یک نوشته (وجود آن را پیش از حذف تأیید می‌کند). */
    public function delete(int $id): void
    {
        $this->repository->find($id);
        $this->repository->delete($id);
    }

    /** به‌روزرسانی عنوان نوشته (slug نیز از روی عنوان جدید بازسازی می‌شود). */
    public function updateTitle(int $id, string $title): BlogEntity
    {
        $post = $this->repository->find($id);

        return $this->repository->save($post->withTitle($title, $this->now()));
    }

    public function find(int $id): BlogEntity
    {
        return $this->repository->find($id);
    }

    /** @return list<BlogEntity> */
    public function listPublished(): array
    {
        return $this->repository->findByStatus(BlogStatus::Published);
    }

    public function findBySlug(string $slug): ?BlogEntity
    {
        return $this->repository->findBySlug($slug);
    }

    private function guard(BlogStatus $from, BlogStatus $to): void
    {
        if (!$from->canTransitionTo($to)) {
            BlogException::raise(
                "انتقال وضعیت غیرمجاز: {$from->value} → {$to->value}",
                ['from' => $from->value, 'to' => $to->value],
            );
        }
    }
}
