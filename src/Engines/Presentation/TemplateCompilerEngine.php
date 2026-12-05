<?php

declare(strict_types=1);

namespace Tavaan\Engines\Presentation;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۹۹ — Template Compiler: کامپایل قالب (phase 1140، template).
 *
 * {{ key }} → مقدار escape‌شده؛ {{{ key }}} → خام؛ {{ $var }} پشتیبانی نمی‌شود (امنیت).
 * وابستگی: engine.file.
 */
final class TemplateCompilerEngine extends AbstractEngine
{
    /** رندر قالب با داده؛ کلیدهای نقطه‌دار پشتیبانی می‌شوند. @param array<string, mixed> $data */
    public function render(string $template, array $data): string
    {
        $result = preg_replace_callback('/\{\{\{\s*([a-zA-Z0-9_.]+)\s*\}\}\}/', static function (array $m) use ($data): string {
            $value = \Tavaan\Engines\Utility\ArrayEngine::dotGet($data, $m[1]);

            return is_scalar($value) || $value === null ? (string) $value : '';
        }, $template) ?? $template;

        $result = preg_replace_callback('/\{\{\s*([a-zA-Z0-9_.]+)\s*\}\}/', static function (array $m) use ($data): string {
            $value = \Tavaan\Engines\Utility\ArrayEngine::dotGet($data, $m[1]);

            return htmlspecialchars(is_scalar($value) || $value === null ? (string) $value : '', \ENT_QUOTES, 'UTF-8');
        }, $result) ?? $result;

        return $result;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.template-compiler', version: '0.1.0', name: 'Template Compiler', persianName: 'کامپایلر قالب', layer: 2, phase: 1140, group: 'template', dependsOn: ['engine.file']);
    }
}
