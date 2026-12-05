<?php

declare(strict_types=1);

namespace Tavaan\Modules\Blog\Integration;

use Tavaan\Kits\CmsKit\Content\ContentEntry;
use Tavaan\Kits\CmsKit\Content\ContentStatus;
use Tavaan\Kits\CmsKit\Repository\ContentRepository;
use Tavaan\Modules\Blog\Domain\BlogEntity;
use Tavaan\Modules\Blog\Domain\BlogStatus;

/**
 * پل یکپارچه‌سازی blog ↔ cms (فاز ۴ نقشه‌راه) — همگام‌سازی نوشتهٔ وبلاگ
 * با ورودی محتوای نوع «post» در مخزن کیت CMS.
 *
 * نوشتهٔ blog با slug یکتا به cms نگاشت می‌شود؛ همگام‌سازی مجدد، ورودی موجود
 * را به‌روز می‌کند (نه ایجاد تکراری). وضعیت‌ها نگاشت دوطرفه دارند
 * (cms دارای pending است که blog ندارد → به draft برمی‌گردد).
 */
final class BlogCmsBridge
{
    public function __construct(
        private ContentRepository $cms,
        private ?\Closure $clock = null,
    ) {
    }

    /** ثبت/به‌روزرسانی یک نوشتهٔ وبلاگ به‌عنوان ورودی محتوای post در cms. */
    public function syncToCms(BlogEntity $post): ContentEntry
    {
        $existing = $this->cms->findBySlug('post', $post->slug);
        $now = $this->clock !== null ? (float) ($this->clock)() : microtime(true);
        $status = $this->mapStatusToCms($post->status);
        if ($existing !== null) {
            return $this->cms->save(
                $existing->withBody($post->body, $post->excerpt, $now)->withStatus($status, $now),
            );
        }
        $entry = new ContentEntry(
            id: 'blog-' . $post->id,
            typeKey: 'post',
            title: $post->title,
            slug: $post->slug,
            body: $post->body,
            excerpt: $post->excerpt,
            status: $status,
            author: $post->author,
            createdAt: $post->createdAt,
            publishedAt: $post->publishedAt,
            updatedAt: $now,
        );

        return $this->cms->save($entry);
    }

    /** بازخوانی نوشتهٔ وبلاگ از مخزن cms (با slug). */
    public function fetchFromCms(string $slug): ?BlogEntity
    {
        $entry = $this->cms->findBySlug('post', $slug);
        if ($entry === null) {
            return null;
        }
        $numericId = str_starts_with($entry->id, 'blog-')
            ? (int) substr($entry->id, 5)
            : crc32($entry->id);

        return new BlogEntity(
            id: $numericId,
            title: $entry->title,
            slug: $entry->slug,
            body: $entry->body,
            excerpt: $entry->excerpt,
            status: $this->mapStatusFromCms($entry->status),
            author: $entry->author,
            createdAt: $entry->createdAt,
            publishedAt: $entry->publishedAt,
            updatedAt: $entry->updatedAt,
        );
    }

    private function mapStatusToCms(BlogStatus $blog): ContentStatus
    {
        return match ($blog->value) {
            'draft' => ContentStatus::Draft,
            'published' => ContentStatus::Published,
            'archived' => ContentStatus::Archived,
        };
    }

    private function mapStatusFromCms(ContentStatus $cms): BlogStatus
    {
        // cms دارای pending است که blog ندارد → به draft برمی‌گردد.
        return match ($cms->value) {
            'published' => BlogStatus::Published,
            'archived' => BlogStatus::Archived,
            default => BlogStatus::Draft,
        };
    }
}
