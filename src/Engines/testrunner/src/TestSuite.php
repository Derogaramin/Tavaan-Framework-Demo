<?php

declare(strict_types=1);

namespace Tavaan\Engines\TestRunner;

/**
 * شیء مقدار یک مجموعهٔ تست — تغییرناپذیر.
 *
 * نام مجموعه، فهرست فایل‌های تست (مسیر مطلق)، و مهلت ایزوله‌سازی (ثانیه) را
 * نگه می‌دارد. discover() آن را از پویش *Test.php می‌سازد.
 *
 * @param list<string> $files
 */
final readonly class TestSuite
{
    public function __construct(
        public string $name,
        public array $files,
        public ?int $timeout = null,
    ) {
    }

    public function count(): int
    {
        return count($this->files);
    }
}
