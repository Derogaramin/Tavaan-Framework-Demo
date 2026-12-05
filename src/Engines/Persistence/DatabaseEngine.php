<?php

declare(strict_types=1);

namespace Tavaan\Engines\Persistence;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۴ — Database: اتصال PDO واقعی (phase 200، persistence).
 *
 * SQLite (pdo_sqlite بومی)؛ پرس‌وجوی نوع‌دار با پارامتر؛
 * شکست اتصال/پرس‌وجو = استثنای نوع‌دار Connection/Query.
 * وابستگی: engine.config.
 */
final class DatabaseEngine extends AbstractEngine
{
    private ?\PDO $pdo = null;
    private string $dsn = '';

    public function connect(string $path): void
    {
        try {
            $dir = dirname($path);
            if (!is_dir($dir)) {
                mkdir($dir, 0777, true);
            }
            $this->pdo = new \PDO('sqlite:' . $path);
            $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);
            $this->pdo->exec('PRAGMA foreign_keys = ON');
            $this->dsn = $path;
        } catch (\PDOException $e) {
            throw \Tavaan\Exception\Infrastructure\Connection::raise(
                'شکست اتصال پایگاه‌داده — connection failure: ' . $e->getMessage(),
                ['path' => $path],
                $e,
            );
        }
    }

    public function pdo(): \PDO
    {
        if ($this->pdo === null) {
            \Tavaan\Exception\Infrastructure\Connection::raise('اتصالی برقرار نیست — no active connection', []);
        }

        return $this->pdo;
    }

    public function isConnected(): bool
    {
        return $this->pdo !== null;
    }

    public function use(string $path): void
    {
        $this->connect($path);
    }

    /** @return list<array<string, mixed>> */
    public function query(string $sql, array $params = []): array
    {
        try {
            $statement = $this->pdo()->prepare($sql);
            $statement->execute($params);

            return $statement->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            throw \Tavaan\Exception\Infrastructure\Query::raise(
                'شکست پرس‌وجو — query failure: ' . $e->getMessage(),
                ['sql' => $sql],
                $e,
            );
        }
    }

    /** اجرای دستور غیرانتخابی؛ تعداد ردیف‌های متأثر. */
    public function execute(string $sql, array $params = []): int
    {
        try {
            $statement = $this->pdo()->prepare($sql);
            $statement->execute($params);

            return $statement->rowCount();
        } catch (\PDOException $e) {
            throw \Tavaan\Exception\Infrastructure\Query::raise(
                'شکست اجرا — execute failure: ' . $e->getMessage(),
                ['sql' => $sql],
                $e,
            );
        }
    }

    public function lastInsertId(): int
    {
        return (int) $this->pdo()->lastInsertId();
    }

    protected function isHealthyCheck(): bool
    {
        return true; // اتصال پیکربندی زمان‌اجراست (connect)؛ سلامت بوت مستقل از آن است
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.database', version: '0.1.0', name: 'Database', persianName: 'پایگاه‌داده', layer: 2, phase: 200, group: 'persistence', dependsOn: ['engine.config']);
    }
}
