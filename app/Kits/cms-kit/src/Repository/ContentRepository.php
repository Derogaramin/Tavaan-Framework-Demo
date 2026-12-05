<?php

declare(strict_types=1);

namespace Tavaan\Kits\CmsKit\Repository;

use Tavaan\Kits\CmsKit\Content\ContentEntry;
use Tavaan\Kits\CmsKit\Content\ContentStatus;
use Tavaan\Kits\CmsKit\Exceptions\CmsKitException;

/**
 * مخزن محتوای درون‌حافظه‌ای — ذخیره و پرس‌وجوی ورودی‌های محتوا.
 *
 * در نسخهٔ تولید، پشت همین قرارداد موتورهای ماندگاری (Database/Repository ORM)
 * قرار می‌گیرند؛ این پیاده‌سازی نمایشی، برای demo و تست قطعی است.
 */
final class ContentRepository
{
    /** @var array<string, ContentEntry> */
    private array $entries = [];

    public function save(ContentEntry $entry): ContentEntry
    {
        $this->entries[$entry->id] = $entry;

        return $entry;
    }

    public function find(string $id): ContentEntry
    {
        if (!isset($this->entries[$id])) {
            CmsKitException::raise("ورودی محتوا یافت نشد: {$id}", ['id' => $id]);
        }

        return $this->entries[$id];
    }

    public function exists(string $id): bool
    {
        return isset($this->entries[$id]);
    }

    public function delete(string $id): void
    {
        unset($this->entries[$id]);
    }

    public function count(): int
    {
        return count($this->entries);
    }

    /** @return list<ContentEntry> */
    public function all(): array
    {
        return array_values($this->entries);
    }

    /** @return list<ContentEntry> */
    public function findByType(string $typeKey): array
    {
        return array_values(array_filter(
            $this->entries,
            static fn (ContentEntry $e): bool => $e->typeKey === $typeKey,
        ));
    }

    /** @return list<ContentEntry> */
    public function findByStatus(ContentStatus $status): array
    {
        return array_values(array_filter(
            $this->entries,
            static fn (ContentEntry $e): bool => $e->status === $status,
        ));
    }

    public function findBySlug(string $typeKey, string $slug): ?ContentEntry
    {
        foreach ($this->entries as $e) {
            if ($e->typeKey === $typeKey && $e->slug === $slug) {
                return $e;
            }
        }

        return null;
    }
}
