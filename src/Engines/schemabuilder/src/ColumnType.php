<?php

declare(strict_types=1);

namespace Tavaan\Engines\SchemaBuilder;

/**
 * نوع ستون — allowlist سخت‌گیرانه برای DDL.
 *
 * فقط این نشانه‌ها در renderColumn مجازند (جلوگیری از تزریق SQL در DDL).
 * SQLite: INTEGER/TEXT/REAL/BLOB/NUMERIC بومی؛ بقیه به TEXT یا معادل نگاشت می‌شوند.
 */
enum ColumnType: string
{
    case INTEGER = 'INTEGER';
    case TEXT = 'TEXT';
    case REAL = 'REAL';
    case BLOB = 'BLOB';
    case NUMERIC = 'NUMERIC';
    case BOOLEAN = 'BOOLEAN';
    case DATE = 'DATE';
    case DATETIME = 'DATETIME';
    case VARCHAR = 'VARCHAR';
}
