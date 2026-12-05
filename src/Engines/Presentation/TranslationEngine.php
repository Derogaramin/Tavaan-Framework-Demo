<?php

declare(strict_types=1);

namespace Tavaan\Engines\Presentation;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۹۶ — Translation: ترجمه (phase 1110، localization).
 *
 * نگاشت locale → کلید → متن؛ کلید نقطه‌دار؛ غیبت = خود کلید (بدون silent crash).
 * وابستگی: engine.file.
 */
final class TranslationEngine extends AbstractEngine
{
    /** @var array<string, array<string, string>> */
    private array $catalogs = [];

    public function load(string $locale, array $translations): void
    {
        foreach ($translations as $key => $text) {
            $this->catalogs[$locale][$key] = (string) $text;
        }
    }

    /** @param array<string, string|int> $replace */
    public function trans(string $key, string $locale = 'fa', array $replace = []): string
    {
        $text = $this->catalogs[$locale][$key] ?? $this->catalogs['fa'][$key] ?? $key;
        foreach ($replace as $search => $value) {
            $text = str_replace(':' . $search, (string) $value, $text);
        }

        return $text;
    }

    public function has(string $key, string $locale = 'fa'): bool
    {
        return isset($this->catalogs[$locale][$key]);
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.translation', version: '0.1.0', name: 'Translation', persianName: 'ترجمه', layer: 1, phase: 1110, group: 'localization', dependsOn: ['engine.file']);
    }
}
