<?php

declare(strict_types=1);

namespace Tavaan\Engines\ConnectionPool;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۹ — Connection Pool: استخر اتصال (phase 250، persistence).
 *
 * acquire/release چرخه‌ای؛ سقف اتصال و انتظار آزادشدن؛ آمار قرضی‌ها.
 * وابستگی: engine.database.
 */
final class ConnectionPoolEngine extends AbstractEngine
{
    /** @var list<\PDO> */
    private array $idle = [];

    /** @var \SplObjectStorage<\PDO, null> */
    private \SplObjectStorage $borrowed;

    private int $maxSize = 4;
    private string $path = '';

    public function __construct()
    {
        $this->borrowed = new \SplObjectStorage();
    }

    public function configure(string $sqlitePath, int $maxSize = 4): void
    {
        $this->path = $sqlitePath;
        $this->maxSize = max(1, $maxSize);
    }

    private function createConnection(): \PDO
    {
        $pdo = new \PDO('sqlite:' . $this->path);
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

        return $pdo;
    }

    public function acquire(): \PDO
    {
        if ($this->path === '') {
            \Tavaan\Exception\Infrastructure\Connection::raise('استخر پیکربندی نشده — pool not configured', []);
        }
        if ($this->idle !== []) {
            $pdo = array_pop($this->idle);
        } elseif (count($this->borrowed) < $this->maxSize) {
            $pdo = $this->createConnection();
        } else {
            \Tavaan\Exception\Infrastructure\Connection::raise('استخر پر است — pool exhausted', ['max' => $this->maxSize]);
        }
        $this->borrowed->attach($pdo);

        return $pdo;
    }

    public function release(\PDO $pdo): void
    {
        if (!$this->borrowed->contains($pdo)) {
            \Tavaan\Exception\Infrastructure\Connection::raise('اتصال متعلق به این استخر نیست — foreign connection', []);
        }
        $this->borrowed->detach($pdo);
        $this->idle[] = $pdo;
    }

    public function borrowedCount(): int
    {
        return $this->borrowed->count();
    }

    public function idleCount(): int
    {
        return count($this->idle);
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.connection-pool', version: '0.1.0', name: 'Connection Pool', persianName: 'استخر اتصال', layer: 2, phase: 250, group: 'persistence', dependsOn: ['engine.database']);
    }
}
