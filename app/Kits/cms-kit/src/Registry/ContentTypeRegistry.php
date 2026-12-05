<?php

declare(strict_types=1);

namespace Tavaan\Kits\CmsKit\Registry;

use Tavaan\Kits\CmsKit\Content\ContentType;
use Tavaan\Kits\CmsKit\Exceptions\CmsKitException;

/**
 * رجیستر نوع‌محتوای CMS — ثبت، بازخوانی و فهرست‌بندی انواع محتوا.
 *
 * کلید هر نوع یکتاست؛ ثبت دوبارهٔ همان کلید با استثنای CmsKit رد می‌شود.
 * این رجیستر در بوت کیت با پنج نوع پیش‌فرض (post/page/media/block/menu-item) پر می‌شود.
 */
final class ContentTypeRegistry
{
    /** @var array<string, ContentType> */
    private array $types = [];

    public function register(ContentType $type): void
    {
        if (isset($this->types[$type->key])) {
            CmsKitException::raise("نوع‌محتوا تکراری است: {$type->key}", ['key' => $type->key]);
        }
        $this->types[$type->key] = $type;
    }

    public function get(string $key): ContentType
    {
        if (!isset($this->types[$key])) {
            CmsKitException::raise("نوع‌محتوا یافت نشد: {$key}", ['key' => $key]);
        }

        return $this->types[$key];
    }

    public function has(string $key): bool
    {
        return isset($this->types[$key]);
    }

    /** @return list<ContentType> */
    public function all(): array
    {
        return array_values($this->types);
    }

    public function count(): int
    {
        return count($this->types);
    }
}
