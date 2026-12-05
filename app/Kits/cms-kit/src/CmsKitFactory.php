<?php

declare(strict_types=1);

namespace Tavaan\Kits\CmsKit;

use Tavaan\Kits\CmsKit\Enums\CmsKitType;

/**
 * کارخانهٔ کیت CMS — ساخت نمونه با variant و ساعت قابل‌تزریق.
 */
final class CmsKitFactory
{
    public static function create(): CmsKit
    {
        return new CmsKit();
    }

    public static function createVariant(CmsKitType $variant, ?\Closure $clock = null): CmsKit
    {
        return new CmsKit($variant, $clock);
    }
}
