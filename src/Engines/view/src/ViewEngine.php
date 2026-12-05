<?php

declare(strict_types=1);

namespace Tavaan\Engines\View;
use Tavaan\Engines\TemplateCompiler\TemplateCompilerEngine;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۴۲ — View: نما (phase 540، presentation).
 *
 * ثبت قالب‌ها درون‌حافظه‌ای + رندر با کامپایلر؛ نمای غایب = استثنا.
 * وابستگی: engine.template-compiler.
 */
final class ViewEngine extends AbstractEngine
{
    /** @var array<string, string> */
    private array $views = [];

    public function __construct(private readonly TemplateCompilerEngine $compiler)
    {
    }

    public function add(string $name, string $template): void
    {
        $this->views[$name] = $template;
    }

    /** @param array<string, mixed> $data */
    public function render(string $name, array $data = []): string
    {
        if (!isset($this->views[$name])) {
            \Tavaan\Exception\Theme\ViewNotFound::raise('نما یافت نشد — view not found: ' . $name, ['view' => $name]);
        }

        return $this->compiler->render($this->views[$name], $data);
    }

    public function exists(string $name): bool
    {
        return isset($this->views[$name]);
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.view', version: '0.1.0', name: 'View', persianName: 'نما', layer: 2, phase: 540, group: 'presentation', dependsOn: ['engine.template-compiler']);
    }
}
