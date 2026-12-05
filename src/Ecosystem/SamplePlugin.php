<?php

declare(strict_types=1);

namespace Tavaan\Ecosystem;

use Tavaan\Manifest\DocId;

/**
 * نمونهٔ قالب‌نوع Plugin (Type0103) — افزونهٔ قابل نصب روی میزبان.
 * شناسهٔ DOC-PLG-01. برخلاف Module (که داخل Store بوت می‌شود)، Plugin
 * روی موتورهای میزبان گیر می‌زند و رفتار را گسترش می‌دهد.
 */
final class SamplePlugin
{
    public function id(): string
    {
        return 'plugin.sample';
    }

    public function name(): string
    {
        return 'Sample Plugin';
    }

    public function version(): string
    {
        return '1.0.0';
    }

    public function docId(): string
    {
        return DocId::forPlugin(1);
    }

    /** @param list<string> $tags */
    public function extend(array $tags): array
    {
        return array_map(static fn (string $t) => '[plugin]' . $t, $tags);
    }
}
