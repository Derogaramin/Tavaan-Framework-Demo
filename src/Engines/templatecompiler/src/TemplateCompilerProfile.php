<?php

declare(strict_types=1);

namespace Tavaan\Engines\TemplateCompiler;

/**
 * نمایهٔ متادیتای موتور Template Compiler — تغییرناپذیر.
 */
final readonly class TemplateCompilerProfile
{
    public function __construct(
        public string $id,
        public string $version,
        public string $group,
        public int $layer,
        public int $phase,
    ) {
    }

    public static function fromManifest(): self
    {
        return new self('engine.template-compiler', '0.1.0', 'template', 2, 1140);
    }
}
