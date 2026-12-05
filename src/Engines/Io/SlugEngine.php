<?php

declare(strict_types=1);

namespace Tavaan\Engines\Io;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۵۷ — Slug: اسلاگ سازگار با فارسی (phase 195، utility).
 *
 * آوانگاری حروف پرکاربرد فارسی و سپس اسلاگ‌سازی امن.
 * وابستگی: engine.string.
 */
final class SlugEngine extends AbstractEngine
{
    private const TRANSLIT = [
        'آ' => 'a', 'ا' => 'a', 'ب' => 'b', 'پ' => 'p', 'ت' => 't', 'ث' => 's', 'ج' => 'j',
        'چ' => 'ch', 'ح' => 'h', 'خ' => 'kh', 'د' => 'd', 'ذ' => 'z', 'ر' => 'r', 'ز' => 'z',
        'ژ' => 'zh', 'س' => 's', 'ش' => 'sh', 'ص' => 's', 'ض' => 'z', 'ط' => 't', 'ظ' => 'z',
        'ع' => 'a', 'غ' => 'gh', 'ف' => 'f', 'ق' => 'gh', 'ک' => 'k', 'گ' => 'g', 'ل' => 'l',
        'م' => 'm', 'ن' => 'n', 'و' => 'v', 'ه' => 'h', 'ی' => 'y', 'ئ' => 'y', 'ؤ' => 'v',
        'ء' => '', 'أ' => 'a', 'إ' => 'e', 'ة' => 'e', 'ى' => 'y',
    ];

    public function make(string $text): string
    {
        $transliterated = strtr($text, self::TRANSLIT);

        return \Tavaan\Engines\Utility\StringEngine::slug($transliterated);
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.slug', version: '0.1.0', name: 'Slug', persianName: 'اسلاگ', layer: 1, phase: 195, group: 'utility', dependsOn: ['engine.string']);
    }
}
