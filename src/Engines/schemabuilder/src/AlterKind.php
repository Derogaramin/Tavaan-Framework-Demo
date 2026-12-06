<?php

declare(strict_types=1);

namespace Tavaan\Engines\SchemaBuilder;

/**
 * نوع عملیات ALTER — allowlist برای alterTable.
 */
enum AlterKind: string
{
    case ADD = 'ADD';
    case DROP = 'DROP';
    case RENAME = 'RENAME';
}
