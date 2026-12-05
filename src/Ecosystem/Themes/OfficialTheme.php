<?php

declare(strict_types=1);

namespace Tavaan\Ecosystem\Themes;

/**
 * تم رسمی Tavaan — نمونهٔ تم اکوسیستم با قالب‌بندی سادهٔ متغیر.
 *
 * موتور Theme (۴۳) و Template Compiler (۹۹) پایهٔ رسمی‌تری ارائه می‌دهند؛
 * این کلاس نمونهٔ سبک یک تم توزیع‌پذیر است.
 */
final class OfficialTheme
{
    public function __construct(private readonly string $name = 'tavaan-official')
    {
    }

    public function name(): string
    {
        return $this->name;
    }

    /** @param array<string, scalar> $vars */
    public function render(string $template, array $vars = []): string
    {
        $out = $template;
        foreach ($vars as $key => $value) {
            $out = str_replace('{{' . $key . '}}', (string) $value, $out);
        }

        return $out;
    }
}
