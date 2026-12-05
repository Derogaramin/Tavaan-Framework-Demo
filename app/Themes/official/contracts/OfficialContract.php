<?php

declare(strict_types=1);

namespace Tavaan\Themes\Official;

/**
 * قرارداد اختصاصی تم رسمی — چیدمان، بلوک و رندر.
 */
interface OfficialContract
{
    public function layout(): Layout;

    /** قرار دادن یک بلوک در ناحیهٔ چیدمان (ناحیهٔ ناموجود رد می‌شود). */
    public function placeBlock(ThemeBlock $block): void;

    /** رندر چیدمان با بلوک‌های قرارگرفته به خروجی HTML. */
    public function render(): string;
}
