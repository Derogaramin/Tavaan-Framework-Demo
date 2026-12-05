<?php

declare(strict_types=1);

namespace Tavaan\Engines\Timestampable;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Transaction\TransactionEngine;

/**
 * موتور ۱۱۲ — Timestampable: مهر زمانی خودکار (phase 340، orm).
 */
final class TimestampableEngine extends AbstractEngine
{
    /** @param array<string, mixed> $row */
    public function stampCreating(array $row): array
    {
        $now = date('c');

        return [...$row, 'created_at' => $row['created_at'] ?? $now, 'updated_at' => $now];
    }

    /** @param array<string, mixed> $row */
    public function stampUpdating(array $row): array
    {
        $row['updated_at'] = date('c');

        return $row;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.timestampable', version: '0.1.0', name: 'Timestampable', persianName: 'مهر زمانی', layer: 2, phase: 340, group: 'orm', dependsOn: ['engine.orm-core']);
    }
}
