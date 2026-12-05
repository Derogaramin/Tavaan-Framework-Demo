<?php

declare(strict_types=1);

namespace Tavaan\Kits\CmsKit\Service;

use Tavaan\Kits\CmsKit\Content\ContentEntry;
use Tavaan\Kits\CmsKit\Content\ContentStatus;
use Tavaan\Kits\CmsKit\Exceptions\CmsKitException;
use Tavaan\Kits\CmsKit\Repository\ContentRepository;

/**
 * انتشاردهندهٔ محتوا — اعمال چرخهٔ وضعیت و زمان‌بندی انتشار.
 *
 * فقط انتقال‌های مجاز (ContentStatus::canTransitionTo) اعمال می‌شوند؛
 * انتقال غیرمجاز با استثنای CmsKit رد می‌شود. ساعت قابل‌تزریق است
 * (پیش‌فرض microtime) تا تست‌ها قطعی شوند.
 */
final class Publisher
{
    public function __construct(
        private ContentRepository $repository,
        private ?\Closure $clock = null,
    ) {
    }

    private function now(): float
    {
        return $this->clock !== null ? (float) ($this->clock)() : microtime(true);
    }

    /** انتشار فوری: draft/pending → published. */
    public function publish(string $entryId): ContentEntry
    {
        $entry = $this->repository->find($entryId);
        $this->guard($entry->status, ContentStatus::Published);

        return $this->repository->save($entry->withStatus(ContentStatus::Published, $this->now()));
    }

    /** بازگرداندن به پیش‌نویس: published/pending → draft. */
    public function unpublish(string $entryId): ContentEntry
    {
        $entry = $this->repository->find($entryId);
        $this->guard($entry->status, ContentStatus::Draft);

        return $this->repository->save($entry->withStatus(ContentStatus::Draft, $this->now()));
    }

    /** بایگانی: published → archived. */
    public function archive(string $entryId): ContentEntry
    {
        $entry = $this->repository->find($entryId);
        $this->guard($entry->status, ContentStatus::Archived);

        return $this->repository->save($entry->withStatus(ContentStatus::Archived, $this->now()));
    }

    /** ارسال برای بازبینی: draft → pending. */
    public function sendForReview(string $entryId): ContentEntry
    {
        $entry = $this->repository->find($entryId);
        $this->guard($entry->status, ContentStatus::Pending);

        return $this->repository->save($entry->withStatus(ContentStatus::Pending, $this->now()));
    }

    /** بررسی مجاز بودن انتقال پیش از اعمال (برای فراخوانی بیرونی). */
    public function canPublish(string $entryId): bool
    {
        return $this->repository->find($entryId)->status->canTransitionTo(ContentStatus::Published);
    }

    /** رد انتقال وضعیت غیرمجاز پیش از اعمال. */
    private function guard(ContentStatus $from, ContentStatus $to): void
    {
        if (!$from->canTransitionTo($to)) {
            CmsKitException::raise(
                "انتقال وضعیت غیرمجاز: {$from->value} → {$to->value}",
                ['from' => $from->value, 'to' => $to->value],
            );
        }
    }
}
