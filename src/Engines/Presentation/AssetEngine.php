<?php

declare(strict_types=1);

namespace Tavaan\Engines\Presentation;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۴۴ — Asset: دارایی نسخه‌دار (phase 560، presentation).
 *
 * URL دارایی با نسخهٔ هش‌محتوا (cache busting).
 * وابستگی: engine.file.
 */
final class AssetEngine extends AbstractEngine
{
    public function __construct(private readonly \Tavaan\Engines\Io\FileEngine $file)
    {
    }

    public function url(string $relativePath): string
    {
        $hash = 'dev';
        if ($this->file->exists($relativePath)) {
            $hash = substr(md5($this->file->read($relativePath)), 0, 8);
        }

        return '/assets/' . ltrim($relativePath, '/') . '?v=' . $hash;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.asset', version: '0.1.0', name: 'Asset', persianName: 'دارایی', layer: 2, phase: 560, group: 'presentation', dependsOn: ['engine.file']);
    }
}
