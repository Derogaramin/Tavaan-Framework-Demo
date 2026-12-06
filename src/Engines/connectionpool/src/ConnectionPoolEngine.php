<?php

declare(strict_types=1);

namespace Tavaan\Engines\ConnectionPool;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Database\DatabaseConnection;
use Tavaan\Exception\Infrastructure\Connection;

/**
 * موتور ۱۹ — Connection Pool: استخر اتصال (phase 250، persistence).
 *
 * اتصال‌ها از DatabaseConnection->createPdo() ساخته می‌شوند (نه PDO دستی).
 * withConnection با try/finally تضمین می‌کند اتصال بازگردانده می‌شود.
 * release: اگر در تراکنش بازمانده → rollBack + ریست حالت به پیش‌فرض.
 * acquire: ping با SELECT 1 پیش از قرض‌دادنِ بیکار؛ اتصال مرده دور ریخته و تازه ساخته می‌شود.
 * idle-eviction: اتصال‌های بیکار > idleTimeout بسته می‌شوند.
 * وابستگی: engine.database (حالا صادقانه — createPdo را از آن می‌گیرد).
 */
final class ConnectionPoolEngine extends AbstractEngine
{
    /** @var array<int, array{pdo:\PDO, ts:float}> */
    private array $idle = [];

    /** @var \SplObjectStorage<\PDO, float> */
    private \SplObjectStorage $borrowed;

    private int $maxSize;
    private float $idleTimeout;

    public function __construct(
        private readonly DatabaseConnection $factory,
        int $maxSize = 4,
        float $idleTimeout = 30.0,
    ) {
        $this->maxSize = max(1, $maxSize);
        $this->idleTimeout = max(0.0, $idleTimeout);
        $this->borrowed = new \SplObjectStorage();
    }

    public function acquire(): \PDO
    {
        $this->evictIdle();
        $pdo = $this->takeIdle() ?? $this->createFresh();
        $this->borrowed->attach($pdo, microtime(true));

        return $pdo;
    }

    public function release(\PDO $pdo): void
    {
        if (!$this->borrowed->contains($pdo)) {
            Connection::raise('اتصال متعلق به این استخر نیست — foreign connection', []);
        }
        $this->borrowed->detach($pdo);
        $this->resetState($pdo);
        $this->idle[] = ['pdo' => $pdo, 'ts' => microtime(true)];
    }

    /** اجرای امن: همیشه release در finally. */
    public function withConnection(callable $fn): mixed
    {
        $pdo = $this->acquire();
        try {
            return $fn($pdo);
        } finally {
            $this->release($pdo);
        }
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
        return new Manifest(
            id: 'engine.connection-pool',
            version: '0.1.0',
            name: 'Connection Pool',
            persianName: 'استخر اتصال',
            layer: 2,
            phase: 250,
            group: 'persistence',
            dependsOn: ['engine.database'],
        );
    }

    private function takeIdle(): ?\PDO
    {
        while ($this->idle !== []) {
            $entry = array_pop($this->idle);
            $pdo = $entry['pdo'];
            if ($this->isAlive($pdo)) {
                return $pdo;
            }
            $this->close($pdo);
        }
        return null;
    }

    private function createFresh(): \PDO
    {
        if (count($this->borrowed) + count($this->idle) >= $this->maxSize) {
            Connection::raise('استخر پر است — pool exhausted', ['max' => $this->maxSize]);
        }
        try {
            return $this->factory->createPdo();
        } catch (\Throwable $e) {
            Connection::raise(
                'ساخت اتصال شکست خورد — connection creation failed',
                ['error' => $e->getMessage()],
                $e,
            );
        }
    }

    private function isAlive(\PDO $pdo): bool
    {
        try {
            $pdo->query('SELECT 1');
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /** ریست حالت قرض‌گرفته‌شده به پیش‌فرض استخر. */
    private function resetState(\PDO $pdo): void
    {
        try {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        } catch (\Throwable) {
            // اتصال ممکن است شکسته باشد؛ در acquire بعدی دور ریخته می‌شود
        }
        try {
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);
        } catch (\Throwable) {
            // نادیده — بهترین تلاش
        }
    }

    /** بستن اتصال‌های بیکارِ بیش از idleTimeout. */
    private function evictIdle(): void
    {
        if ($this->idleTimeout <= 0.0) {
            return;
        }
        $now = microtime(true);
        foreach ($this->idle as $i => $entry) {
            if ($now - $entry['ts'] > $this->idleTimeout) {
                $this->close($entry['pdo']);
                unset($this->idle[$i]);
            }
        }
        $this->idle = array_values($this->idle);
    }

    private function close(\PDO $pdo): void
    {
        // PDO از دست زدن به شیء بسته می‌شود؛ صریح null‌گذاری برای GC
        unset($pdo);
    }
}
