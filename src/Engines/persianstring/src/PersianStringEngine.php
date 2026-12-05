<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianString;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۷۹ — Persian String: آشکارسازی فارسی، جهت RTL/LTR و نرمال‌سازی.
 * phase 820، layer 0، group persian-first، profile shared+full، survival vital.
 */
final class PersianStringEngine extends AbstractEngine
{
    private const PERSIAN_PATTERN = '/[\x{0600}-\x{06FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u';

    public function isPersian(string $text): bool
    {
        return (bool) preg_match(self::PERSIAN_PATTERN, $text);
    }

    /** نرمال‌سازی: حذف فاصلهٔ نرم، یکپارچه‌سازی فضاهای سفید و trim. */
    public function normalize(string $text): string
    {
        $text = str_replace(["\xc2\xad", "\xe2\x80\x8b", "\xe2\x80\x8c"], '', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /** جهت اولین نویسهٔ قوی: 'rtl' یا 'ltr'. */
    public function direction(string $text): string
    {
        if (preg_match('/^[\s]*[\x{0600}-\x{06FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u', $text)) {
            return 'rtl';
        }

        return 'ltr';
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.persian-string',
            version: '0.1.0',
            name: 'Persian String',
            persianName: 'رشتهٔ فارسی',
            contract: 'EngineContract',
            layer: 0,
            phase: 820,
            group: 'persian-first',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
