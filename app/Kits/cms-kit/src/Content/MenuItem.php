<?php

declare(strict_types=1);

namespace Tavaan\Kits\CmsKit\Content;

/**
 * آیتم منو — گره درختی تغییرناپذیر.
 *
 * هر منو مجموعه‌ای از آیتم‌هاست؛ هر آیتم با parentId به والد خود متصل می‌شود
 * (parentId تهی = ریشه). ترتیب نمایش با فیلد order تعیین می‌شود.
 */
final readonly class MenuItem
{
    public function __construct(
        public string $id,
        public string $label,
        public string $url,
        public int $order,
        public ?string $parentId = null,
    ) {
    }

    public function isRoot(): bool
    {
        return $this->parentId === null;
    }
}
