<?php

declare(strict_types=1);

namespace Tavaan\Themes\Official;

/**
 * ناحیهٔ تم — تغییرناپذیر.
 *
 * هر ناحیه (header/main/sidebar/footer) ظرفی برای قرارگیری بلوک‌هاست.
 */
final readonly class Region
{
    public function __construct(
        public string $name,
        public int $capacity = 10,
    ) {
    }
}
