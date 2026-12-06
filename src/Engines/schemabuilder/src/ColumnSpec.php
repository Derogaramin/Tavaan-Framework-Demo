<?php

declare(strict_types=1);

namespace Tavaan\Engines\SchemaBuilder;

/**
 * مشخصهٔ ستون — مقدار-شیء تغییرناپذیر برای DDL امن.
 *
 * نام/نوع از allowlist عبور می‌کنند (در renderColumn)؛ هیچ رشتهٔ خام DDL پذیرفته نمی‌شود.
 * foreignKey به‌صورت (table, col) — هر دو شناسه از Quoter عبور می‌کنند.
 */
final readonly class ColumnSpec
{
    /**
     * @param ?array{string,string} $foreignKey [table, column]
     */
    public function __construct(
        public string $name,
        public ColumnType $type,
        public ?int $length = null,
        public bool $nullable = true,
        public bool $primary = false,
        public bool $unique = false,
        public mixed $default = null,
        public bool $hasDefault = false,
        public ?array $foreignKey = null,
    ) {
    }
}
