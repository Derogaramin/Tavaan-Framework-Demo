<?php

declare(strict_types=1);

namespace Tavaan\Engines\Database;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Exception\Infrastructure\Connection;
use Tavaan\Exception\Infrastructure\Query;

/**
 * موتور ۱۴ — Database: اتصال PDO واقعی (phase 200، persistence).
 *
 * SQLite (pdo_sqlite بومی)؛ پرس‌وجوی نوع‌دار با پارامتر `?`.
 * ریشهٔ رفع SQLi شناسه‌ها: `quoteIdentifier()` متمرکز (delegates to Quoter).
 * شکست اتصال/پرس‌وجو = استثنای نوع‌دار Connection/Query با پیام ایمن (بدون getMessage در message).
 * وابستگی: هیچ (engine.config پیش‌تر تعریف‌شده ولی استفاده‌نشده بود → حذف شد، سند شده).
 */
final class DatabaseEngine extends AbstractEngine implements DatabaseConnection
{
    private ?\PDO $pdo = null;
    private string $dsn = '';

    /** مسیر پیکربندی‌شده (فقط مسیر برای SQLite در context امن است). */
    private string $path = '';

    /** مود دسترسی دایرکتوری پایگاه‌داده (پیش‌فرض 0700 — مالک‌تنها). */
    private int $dirMode = 0700;

    /**
     * نقل‌قال شناسهٔ امن — نقطهٔ متمرکز برای همهٔ موتورهای ماندگاری.
     * نامعتبر → DatabaseEngineException با nameHash (نه نام خام).
     */
    public function quoteIdentifier(string $name): string
    {
        return Quoter::quote($name);
    }

    public function connect(string $path): void
    {
        $this->path = $path;
        $this->dsn = $path;
        $dir = dirname($path);
        $this->ensureDir($dir);
        try {
            $this->pdo = $this->createPdo();
        } catch (\PDOException $e) {
            // پیام ایمن؛ خطای خام فقط در context (مسیر برای SQLite مجاز است).
            Connection::raise(
                'شکست اتصال پایگاه‌داده — database connection failed',
                ['path' => $path, 'error' => $e->getMessage()],
                $e,
            );
        }
    }

    private function ensureDir(string $dir): void
    {
        if ($dir === '' || $dir === '.' || is_dir($dir)) {
            return;
        }
        $old = umask(0);
        try {
            @mkdir($dir, $this->dirMode, true);
        } finally {
            umask($old);
        }
    }

    /** ساخت یک اتصال تازه با پیکربندی جاری (برای استخر اتصال و connect). */
    public function createPdo(): \PDO
    {
        if ($this->dsn === '') {
            Connection::raise(
                'مسیر پایگاه‌داده پیکربندی نشده — no path configured',
                ['nameHash' => hash('sha256', $this->path)],
            );
        }
        $pdo = new \PDO('sqlite:' . $this->dsn);
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');

        return $pdo;
    }

    public function pdo(): \PDO
    {
        if ($this->pdo === null) {
            Connection::raise('اتصالی برقرار نیست — no active connection', []);
        }

        return $this->pdo;
    }

    public function isConnected(): bool
    {
        return $this->pdo !== null;
    }

    /**
     * @deprecated از connect() استفاده کنید؛ نام مستعار برای سازگاری تاریخی.
     */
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
            Query::raise(
                'شکست پرس‌وجو — query failure',
                ['sql' => $sql, 'error' => $e->getMessage()],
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
            Query::raise(
                'شکست اجرا — execute failure',
                ['sql' => $sql, 'error' => $e->getMessage()],
                $e,
            );
        }
    }

    /**
     * شناسهٔ آخرین درج را به‌صورت رشتهٔ خام برمی‌گرداند (PG string-PK حفظ می‌شود).
     * فراخوان‌ها در صورت نیاز به int خودش cast می‌کنند.
     */
    public function lastInsertId(): string
    {
        return (string) $this->pdo()->lastInsertId();
    }

    protected function isHealthyCheck(): bool
    {
        // سلامت بوت مستقل از اتصال (connect در زمان‌اجراست)؛
        // اگر متصل است، با ping واقعی بررسی می‌شود.
        if ($this->pdo === null) {
            return true;
        }
        try {
            $this->pdo->query('SELECT 1');

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.database',
            version: '0.1.0',
            name: 'Database',
            persianName: 'پایگاه‌داده',
            layer: 2,
            phase: 200,
            group: 'persistence',
            dependsOn: [],
        );
    }
}
