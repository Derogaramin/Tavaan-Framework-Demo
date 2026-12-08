<?php

declare(strict_types=1);

namespace Tavaan\Engines\Cli;

/**
 * شیء مقدار آرگومان‌های تجزیه‌شده — تغییرناپذیر.
 *
 * پرچم‌ها (boolean)، گزینه‌ها (key→value)، و آرگومان‌های مکانی (لیست) را پس از
 * تجزیهٔ argv نگه می‌دارد. دسترسی فقط‌خواندنی برای جلوگیری از جهش دستی.
 */
final readonly class CliArgs
{
    /**
     * @param array<string, bool>          $flags
     * @param array<string, string>        $opts
     * @param list<string>                 $positionals
     * @param list<CliArgument>            $tokens
     */
    public function __construct(
        public array $flags = [],
        public array $opts = [],
        public array $positionals = [],
        public array $tokens = [],
    ) {
    }

    public function hasFlag(string $name): bool
    {
        return isset($this->flags[$name]) && $this->flags[$name] === true;
    }

    public function opt(string $name, ?string $default = null): ?string
    {
        return $this->opts[$name] ?? $default;
    }

    public function positional(int $index, ?string $default = null): ?string
    {
        return $this->positionals[$index] ?? $default;
    }
}
