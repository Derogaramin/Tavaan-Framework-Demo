<?php

declare(strict_types=1);

namespace Tavaan\Themes\Official;

/**
 * رندرکنندهٔ تم — چیدمان و بلوک‌ها را به خروجی HTML می‌بافد.
 *
 * بلوک‌های غیرفعال و بلوک‌های با ناحیهٔ ناموجود در چیدمان نادیده گرفته می‌شوند.
 * در فاز ۴ به ViewEngine متصل می‌شود؛ این پیاده‌سازی نمایشی و قطعی است.
 */
final class ThemeRenderer
{
    /**
     * @param list<ThemeBlock> $blocks
     */
    public function renderLayout(Layout $layout, array $blocks): string
    {
        $byRegion = [];
        foreach ($blocks as $b) {
            if (!$b->isActive || !$layout->hasRegion($b->region)) {
                continue;
            }
            $byRegion[$b->region][] = $b->html;
        }
        $out = '<div class="layout ' . $layout->name . '">';
        foreach ($layout->regions as $r) {
            $content = implode("\n", $byRegion[$r->name] ?? []);
            $out .= '<section class="region ' . $r->name . '">' . $content . '</section>';
        }

        return $out . '</div>';
    }
}
