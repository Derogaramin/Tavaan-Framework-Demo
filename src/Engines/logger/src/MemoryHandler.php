<?php

declare(strict_types=1);

namespace Tavaan\Engines\Logger;

/**
 * هندلر حافظه — دوگانهٔ تست (موتور ۳۳).
 *
 * رکوردها را درون‌حافظه‌ای نگه می‌دارد تا تست‌ها بتوانند بدون فایل/سینک بیرونی
 * رفتار ثبت را بازرسی کنند. سقف FIFO برای پرهیز از رشد نامحدود در اجرای طولانی.
 */
final class MemoryHandler implements LogHandlerContract
{
    private const CAP = 10000;

    /** @var list<LogEntry> */
    private array $entries = [];

    public function handle(LogEntry $entry): void
    {
        $this->entries[] = $entry;
        if (count($this->entries) > self::CAP) {
            array_shift($this->entries);
        }
    }

    /** @return list<LogEntry> */
    public function entries(): array
    {
        return $this->entries;
    }

    public function count(): int
    {
        return count($this->entries);
    }

    public function countByLevel(string $level): int
    {
        $n = 0;
        foreach ($this->entries as $e) {
            if ($e->level === $level) {
                $n++;
            }
        }

        return $n;
    }

    public function clear(): void
    {
        $this->entries = [];
    }
}
