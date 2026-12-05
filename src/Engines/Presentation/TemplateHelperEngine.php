<?php

declare(strict_types=1);

namespace Tavaan\Engines\Presentation;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۰۰ — Template Helper: دستیاران قالب (phase 1150، template).
 *
 * escape/asset/csrfField پیوند‌خورده با موتورها.
 * وابستگی: engine.view.
 */
final class TemplateHelperEngine extends AbstractEngine
{
    private string $csrfToken = '';

    public function e(string $value): string
    {
        return htmlspecialchars($value, \ENT_QUOTES, 'UTF-8');
    }

    public function useCsrfToken(string $token): void
    {
        $this->csrfToken = $token;
    }

    public function csrfField(): string
    {
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars($this->csrfToken, \ENT_QUOTES) . '">';
    }

    /** فرمت سادهٔ تاریخ/عدد برای قالب. */
    public function persianDigits(string|int $value): string
    {
        return \Tavaan\Engines\Utility\StringEngine::toPersianDigits((string) $value);
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.template-helper', version: '0.1.0', name: 'Template Helper', persianName: 'دستیار قالب', layer: 2, phase: 1150, group: 'template', dependsOn: ['engine.view']);
    }
}
