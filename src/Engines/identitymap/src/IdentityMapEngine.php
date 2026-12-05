<?php

declare(strict_types=1);

namespace Tavaan\Engines\IdentityMap;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Transaction\TransactionEngine;

/**
 * موتور ۱۰۷ — Identity Map: یکتایی نمونه (phase 290، orm).
 *
 * هر کلید (جدول، شناسه) فقط یک نمونه؛ تضاد = IdentityMap exception.
 */
final class IdentityMapEngine extends AbstractEngine
{
    /** @var array<string, object> */
    private array $map = [];

    public function get(string $table, int $id): ?object
    {
        return $this->map[$table . ':' . $id] ?? null;
    }

    public function set(string $table, int $id, object $entity): void
    {
        $key = $table . ':' . $id;
        if (isset($this->map[$key]) && $this->map[$key] !== $entity) {
            \Tavaan\Exception\Infrastructure\IdentityMap::raise(
                'نمونهٔ متفاوت برای کلید یکتا — identity conflict: ' . $key,
                ['key' => $key],
            );
        }
        $this->map[$key] = $entity;
    }

    public function remove(string $table, int $id): void
    {
        unset($this->map[$table . ':' . $id]);
    }

    public function count(): int
    {
        return count($this->map);
    }

    public function clear(): void
    {
        $this->map = [];
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.identity-map', version: '0.1.0', name: 'Identity Map', persianName: 'نقشهٔ هویت', layer: 2, phase: 290, group: 'orm', dependsOn: ['engine.orm-core']);
    }
}
