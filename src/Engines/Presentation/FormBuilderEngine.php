<?php

declare(strict_types=1);

namespace Tavaan\Engines\Presentation;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۰۳ — Form Builder: سازندهٔ فرم امن (phase 565، presentation).
 *
 * خروجی HTML escape‌شده؛ مقادیر همیشه htmlspecialchars.
 * وابستگی: engine.view، engine.validator.
 */
final class FormBuilderEngine extends AbstractEngine
{
    public function open(string $action, string $method = 'POST', array $attributes = []): string
    {
        $attrs = '';
        foreach ($attributes as $k => $v) {
            $attrs .= ' ' . htmlspecialchars($k, \ENT_QUOTES) . '="' . htmlspecialchars((string) $v, \ENT_QUOTES) . '"';
        }

        return '<form action="' . htmlspecialchars($action, \ENT_QUOTES) . '" method="' . htmlspecialchars(strtoupper($method), \ENT_QUOTES) . '"' . $attrs . '>';
    }

    public function close(): string
    {
        return '</form>';
    }

    public function input(string $name, string $type = 'text', ?string $value = null, ?string $label = null): string
    {
        $html = $label === null ? '' : '<label for="' . htmlspecialchars($name, \ENT_QUOTES) . '">' . htmlspecialchars($label, \ENT_QUOTES) . '</label>';

        return $html . '<input type="' . htmlspecialchars($type, \ENT_QUOTES) . '" name="' . htmlspecialchars($name, \ENT_QUOTES) . '" id="' . htmlspecialchars($name, \ENT_QUOTES) . '" value="' . htmlspecialchars((string) ($value ?? ''), \ENT_QUOTES) . '">';
    }

    public function hidden(string $name, string $value): string
    {
        return $this->input($name, 'hidden', $value);
    }

    public function submit(string $label = 'ثبت'): string
    {
        return '<button type="submit">' . htmlspecialchars($label, \ENT_QUOTES) . '</button>';
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.form-builder', version: '0.1.0', name: 'Form Builder', persianName: 'سازندهٔ فرم', layer: 2, phase: 565, group: 'presentation', dependsOn: ['engine.view', 'engine.validator']);
    }
}
