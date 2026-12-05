<?php

declare(strict_types=1);

namespace Tavaan\Kits\CmsKit;

final class CmsKitFactory
{
    public static function create(): CmsKit
    {
        return new CmsKit();
    }
}
