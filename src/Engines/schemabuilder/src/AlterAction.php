<?php

declare(strict_types=1);

namespace Tavaan\Engines\SchemaBuilder;

/**
 * عملیات ALTER TABLE — مقدار-شیء تغییرناپذیر.
 *
 * ADD: ستون جدید با ColumnSpec.
 * DROP: حذف ستون به‌نام name.
 * RENAME: تغییر نام name → newName.
 */
final readonly class AlterAction
{
    public function __construct(
        public AlterKind $kind,
        public ?ColumnSpec $column = null,
        public ?string $name = null,
        public ?string $newName = null,
    ) {
    }

    public static function add(ColumnSpec $spec): self
    {
        return new self(AlterKind::ADD, column: $spec);
    }

    public static function drop(string $name): self
    {
        return new self(AlterKind::DROP, name: $name);
    }

    public static function rename(string $from, string $to): self
    {
        return new self(AlterKind::RENAME, name: $from, newName: $to);
    }
}
