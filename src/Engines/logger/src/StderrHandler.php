<?php

declare(strict_types=1);

namespace Tavaan\Engines\Logger;

/**
 * هندلر STDERR — نوشتن رکورد به جریان خطای استاندارد (موتور ۳۳).
 *
 * برای کاربری CLI/کشت‌دهی که می‌خواهد لاگ‌ها به stderr برود تا stdout تمیز
 * بماند. رشتهٔ کانونیک: `[LEVEL] message {json context} at`.
 */
final class StderrHandler implements LogHandlerContract
{
    public function handle(LogEntry $entry): void
    {
        $context = $entry->context === [] ? '' : ' ' . json_encode($entry->context, JSON_UNESCAPED_UNICODE);
        $line = sprintf('[%s] %s%s @ %s', $entry->level, $entry->sanitizedMessage, $context, $entry->at);
        fwrite(\STDERR, $line . "\n");
    }
}
