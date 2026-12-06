<?php

declare(strict_types=1);

namespace Tavaan\Engines\Transaction;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Database\DatabaseConnection;
use Tavaan\Engines\Transaction\Exceptions\TransactionEngineException;

/**
 * موتور ۱۷ — Transaction: تراکنش با سطح تودرتو واقعی (phase 230، persistence).
 *
 * تودرتو واقعی با SAVEPOINT در SQLite: سطح ۰ = BEGIN/COMMIT/ROLLBACK واقعی؛
 * سطح ≥۱ = SAVEPOINT tavaan_sp_<n> / RELEASE / ROLLBACK TO SAVEPOINT.
 * commit در سطح ۰ idempotent است؛ شکستِ commit → rollBack اجباری پیش از rethrow.
 * run() با finally تضمین می‌کند تراکنش باز نمی‌ماند؛ retry deadlock روی SQLSTATE 40001/40P01.
 * وابستگی: engine.database (DatabaseConnection).
 */
final class TransactionEngine extends AbstractEngine
{
    private const SAVEPOINT_PREFIX = 'tavaan_sp_';
    private const DEADLOCK_STATES = ['40001', '40P01'];
    private const MAX_RETRY = 3;

    private int $level = 0;

    public function __construct(private readonly DatabaseConnection $database)
    {
    }

    public function begin(): void
    {
        if ($this->level === 0) {
            $this->database->pdo()->beginTransaction();
        } else {
            $this->database->pdo()->exec('SAVEPOINT ' . self::SAVEPOINT_PREFIX . $this->level);
        }
        $this->level++;
    }

    /**
     * commit در سطح ۰ no-op است (idempotent — بدون پرتاب).
     * سطح ۱ → pdo commit (با محافظت شکست → rollBack)؛ سطح ≥۲ → RELEASE SAVEPOINT.
     */
    public function commit(): void
    {
        if ($this->level === 0) {
            return;
        }
        $this->level--;
        if ($this->level === 0) {
            $this->commitOuter();
            return;
        }
        $this->database->pdo()->exec('RELEASE SAVEPOINT ' . self::SAVEPOINT_PREFIX . $this->level);
    }

    /** commit واقعی با محافظت شکست: اگر commit پرتاب کرد و هنوز در تراکنشیم، rollBack. */
    private function commitOuter(): void
    {
        $pdo = $this->database->pdo();
        try {
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                try {
                    $pdo->rollBack();
                } catch (\Throwable) {
                    // بهترین تلاش؛ استثنای اصلی پرتاب می‌شود
                }
            }
            throw $e;
        }
    }

    /**
     * rollback در سطح ۰ no-op است (idempotent).
     * سطح ۱ → pdo rollBack (ریست به ۰)؛ سطح ≥۲ → ROLLBACK TO SAVEPOINT (کاهش یک سطح، نه ریست).
     */
    public function rollback(): void
    {
        if ($this->level === 0) {
            return;
        }
        if ($this->level === 1) {
            $this->database->pdo()->rollBack();
            $this->level = 0;
            return;
        }
        $this->level--;
        $this->database->pdo()->exec('ROLLBACK TO SAVEPOINT ' . self::SAVEPOINT_PREFIX . $this->level);
    }

    /**
     * اجرای امن با retry deadlock: begin داخل try؛ شکست → rollback در finally.
     * retry روی SQLSTATE 40001 (MySQL) / 40P01 (Postgres) تا ۳ بار با backoff نمایی.
     * SQLite deadlock ندارد (تست با mock SQLSTATE بررسی می‌شود).
     */
    public function run(callable $work): mixed
    {
        $lastError = null;
        for ($attempt = 1; $attempt <= self::MAX_RETRY; $attempt++) {
            $this->begin();
            try {
                $result = $work();
                $this->commit();

                return $result;
            } catch (\Throwable $e) {
                $this->safeRollbackToLevel();
                if ($this->isDeadlock($e) && $attempt < self::MAX_RETRY) {
                    $lastError = $e;
                    usleep(50000 * (2 ** ($attempt - 1))); // 50ms, 100ms, ...
                    continue;
                }
                throw $e;
            }
        }
        // هرگز نمی‌رسد (حلقه rethrow می‌کند) — برای type-safety.
        throw $lastError ?? TransactionEngineException::raise('retry ناموفق — retry exhausted', []);
    }

    /** rollback تا سطح صحیح (نمی‌ریزد به ۰ اگر تودرتو است). */
    private function safeRollbackToLevel(): void
    {
        if ($this->level === 0) {
            return;
        }
        try {
            $this->rollback();
        } catch (\Throwable) {
            // اتصال ممکن است از دست رفته باشد؛ سطح را ریست می‌کنیم تا نشت نشود
            $this->level = 0;
        }
    }

    private function isDeadlock(\Throwable $e): bool
    {
        if (!$e instanceof \PDOException) {
            return false;
        }
        $code = (string) $e->getCode();
        if (in_array($code, self::DEADLOCK_STATES, true)) {
            return true;
        }
        $sqlstate = (string) ($e->errorInfo[0] ?? '');
        return in_array($sqlstate, self::DEADLOCK_STATES, true);
    }

    public function level(): int
    {
        return $this->level;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.transaction',
            version: '0.1.0',
            name: 'Transaction',
            persianName: 'تراکنش',
            layer: 2,
            phase: 230,
            group: 'persistence',
            dependsOn: ['engine.database'],
        );
    }
}
