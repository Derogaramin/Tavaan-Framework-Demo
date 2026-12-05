<?php

declare(strict_types=1);

namespace Tavaan\Engines\Presentation;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۴۳ — Theme: تم با ارث‌بری (phase 550، presentation).
 *
 * تم فعال + تم والد؛ حل نما از تم فعال و سپس والد.
 * وابستگی: engine.view.
 */
final class ThemeEngine extends AbstractEngine
{
    private string $active = 'default';
    private string $parent = '';

    /** @var array<string, array<string, string>> تم → نام نما → قالب */
    private array $views = [];

    public function use(string $theme, string $parent = ''): void
    {
        $this->active = $theme;
        $this->parent = $parent;
    }

    public function active(): string
    {
        return $this->active;
    }

    public function addView(string $theme, string $name, string $template): void
    {
        $this->views[$theme][$name] = $template;
    }

    /** حل قالب نما: تم فعال → والد → شکست = استثنا. */
    public function resolve(string $name): string
    {
        if (isset($this->views[$this->active][$name])) {
            return $this->views[$this->active][$name];
        }
        if ($this->parent !== '' && isset($this->views[$this->parent][$name])) {
            return $this->views[$this->parent][$name];
        }
        if (isset($this->views['default'][$name])) {
            return $this->views['default'][$name];
        }
        \Tavaan\Exception\Theme\ViewNotFound::raise('قالب تم یافت نشد — theme view not found: ' . $name, ['theme' => $this->active, 'view' => $name]);
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.theme', version: '0.1.0', name: 'Theme', persianName: 'تم', layer: 2, phase: 550, group: 'presentation', dependsOn: ['engine.view']);
    }
}
