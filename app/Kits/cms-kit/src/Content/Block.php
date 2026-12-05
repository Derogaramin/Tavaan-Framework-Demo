<?php

declare(strict_types=1);

namespace Tavaan\Kits\CmsKit\Content;

/**
 * بلوک قابل‌استفادهٔ مجدد — محتوای منطق‌محور مرتبط با یک ناحیه (region).
 *
 * بلوک‌ها قطعات مستقلی هستند که در نواحی تم (مثل sidebar، footer) قابل‌قرارگیری‌اند
 * و فعال/غیرفعال می‌شوند بدون نیاز به ویرایش برگه.
 */
final readonly class Block
{
    public function __construct(
        public string $key,
        public string $region,
        public string $title,
        public string $body,
        public bool $isActive = true,
    ) {
    }

    public function isPlacedIn(string $region): bool
    {
        return $this->region === $region && $this->isActive;
    }
}
