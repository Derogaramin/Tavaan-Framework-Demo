<?php

declare(strict_types=1);

namespace Tavaan\Kits\CmsKit;

use Tavaan\Core\Contracts\KitContract;
use Tavaan\Core\Contracts\LifecycleContract;
use Tavaan\Core\Contracts\Manifest;
use Tavaan\Kits\CmsKit\Content\ContentEntry;
use Tavaan\Kits\CmsKit\Content\ContentStatus;
use Tavaan\Kits\CmsKit\Content\ContentType;
use Tavaan\Kits\CmsKit\Enums\CmsKitType;
use Tavaan\Kits\CmsKit\Exceptions\CmsKitException;
use Tavaan\Kits\CmsKit\Registry\ContentTypeRegistry;
use Tavaan\Kits\CmsKit\Repository\ContentRepository;
use Tavaan\Kits\CmsKit\Service\Publisher;

/**
 * کیت CMS — هویت مدیریت محتوای Tavaan (ساختار جدید.md بخش ۱۹).
 *
 * سه زیرسامانه را در خود جای می‌دهد: رجیستر نوع‌محتوا، مخزن محتوا، انتشاردهنده.
 * نوع‌محتوای پیش‌فرض (post/page/media/block/menu-item) در بوت ثبت می‌شود.
 * شناسهٔ ورودی‌ها خودکفاست (UUID v4-ish بدون وابستگی به موتور uuid بیرونی).
 */
final class CmsKit implements KitContract, CmsKitContract
{
    private string $state = LifecycleContract::STATE_NEW;
    private ContentTypeRegistry $types;
    private ContentRepository $repository;
    private Publisher $publisher;

    public function __construct(
        private readonly CmsKitType $variant = CmsKitType::Standard,
        private readonly ?\Closure $clock = null,
    ) {
        $this->types = new ContentTypeRegistry();
        $this->repository = new ContentRepository();
        $this->publisher = new Publisher($this->repository, $this->clock);
    }

    public function register(): void
    {
        $this->state = LifecycleContract::STATE_REGISTERED;
    }

    public function boot(): void
    {
        $defaults = [
            ContentType::post(),
            ContentType::page(),
            ContentType::media(),
            ContentType::block(),
            ContentType::menuItem(),
        ];
        foreach ($defaults as $type) {
            if (!$this->types->has($type->key)) {
                $this->types->register($type);
            }
        }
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
            id: 'kit.cms-kit',
            version: '0.2.0',
            name: 'CmsKit',
            persianName: 'کیت مدیریت محتوا',
        );
    }

    // --- CmsKitContract: توانمندی‌های اختصاصی CMS ---

    public function contentTypeRegistry(): ContentTypeRegistry
    {
        return $this->types;
    }

    public function repository(): ContentRepository
    {
        return $this->repository;
    }

    public function publisher(): Publisher
    {
        return $this->publisher;
    }

    public function createEntry(string $typeKey, string $title, string $body, string $author = 'system'): ContentEntry
    {
        if (!$this->types->has($typeKey)) {
            CmsKitException::raise("نوع‌محتوا ثبت نشده: {$typeKey}", ['key' => $typeKey]);
        }
        $now = $this->clock !== null ? (float) ($this->clock)() : microtime(true);
        $entry = new ContentEntry(
            id: $this->newId(),
            typeKey: $typeKey,
            title: $title,
            slug: ContentEntry::slugify($title),
            body: $body,
            excerpt: mb_substr($body, 0, 160),
            status: ContentStatus::Draft,
            author: $author,
            createdAt: $now,
            publishedAt: null,
            updatedAt: $now,
        );

        return $this->repository->save($entry);
    }

    public function publish(string $entryId): ContentEntry
    {
        return $this->publisher->publish($entryId);
    }

    /** شناسهٔ یکتای ورودی — UUID v4-ish، خودکفا (بدون وابستگی به موتور uuid). */
    private function newId(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s-%s-%s-%s-%s', str_split(bin2hex($bytes), 4));
    }
}
