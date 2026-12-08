<?php

declare(strict_types=1);

namespace Tavaan\Engines\Asset;

/**
 * پیکربندی دارایی — شیء مقدار تغییرناپذیر (موتور ۴۴).
 *
 * baseUri: پیشوند URI پایه (پیش‌فرض /assets/).
 * cdnBase: میزبان CDN مطلق اختیاری (برای cdn()).
 * manifestPath: مسیر مانیفست دارایی اختیاری (آینده).
 * standalone در کنار FileEngine (وابستگی engine.file).
 */
final readonly class AssetConfig
{
    public function __construct(
        public string $baseUri = '/assets/',
        public ?string $cdnBase = null,
        public ?string $manifestPath = null,
    ) {
    }
}
