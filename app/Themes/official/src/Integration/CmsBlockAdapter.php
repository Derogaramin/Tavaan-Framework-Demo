<?php

declare(strict_types=1);

namespace Tavaan\Themes\Official\Integration;

use Tavaan\Kits\CmsKit\Content\Block as CmsBlock;
use Tavaan\Themes\Official\ThemeBlock;

/**
 * انطباق‌دهندهٔ بلوک cms → بلوک تم official (فاز ۴ نقشه‌راه).
 *
 * بلوک‌های کیت CMS (بدنهٔ محتوایی) را به ThemeBlock (html قابل‌رندر در ناحیه)
 * نگاشت می‌کند تا تم official بتواند بلوک‌های cms را در نواحی خود قرار دهد.
 */
final class CmsBlockAdapter
{
    public static function toThemeBlock(CmsBlock $block): ThemeBlock
    {
        return new ThemeBlock(
            key: $block->key,
            region: $block->region,
            html: $block->body,
            isActive: $block->isActive,
        );
    }

    /**
     * @param list<CmsBlock> $blocks
     * @return list<ThemeBlock>
     */
    public static function toThemeBlocks(array $blocks): array
    {
        return array_map(self::toThemeBlock(...), $blocks);
    }
}
