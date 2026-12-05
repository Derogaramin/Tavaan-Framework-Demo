<?php

declare(strict_types=1);

namespace Tavaan\Engines\Transaction;
use Tavaan\Engines\Database\DatabaseEngine;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۷ — Transaction: تراکنش با سطح تودرتو (phase 230، persistence).
 *
 * begin/commit/rollback؛ سطح تودرتوی صفر = COMMIT واقعی؛
 * هر شکست = Transaction exception. وابستگی: engine.database.
 */
final class TransactionEngine extends AbstractEngine
{
    private int $level = 0;

    public function __construct(private readonly DatabaseEngine $database)
    {
    }

    public function begin(): void
    {
        if ($this->level === 0) {
            $this->database->pdo()->beginTransaction();
        }
        $this->level++;
    }

    public function commit(): void
    {
        if ($this->level === 0) {
            \Tavaan\Exception\Infrastructure\Transaction::raise('تراکنش بازی باز نیست — no active transaction', ['level' => 0]);
        }
        $this->level--;
        if ($this->level === 0) {
            $this->database->pdo()->commit();
        }
    }

    public function rollback(): void
    {
        if ($this->level === 0) {
            \Tavaan\Exception\Infrastructure\Transaction::raise('تراکنش بازی برای بازگردانی نیست — nothing to rollback', ['level' => 0]);
        }
        $this->database->pdo()->rollBack();
        $this->level = 0;
    }

    /** اجرای امن: شکست → rollback خودکار و پرتاب مجدد. */
    public function run(callable $work): mixed
    {
        $this->begin();
        try {
            $result = $work();
            $this->commit();

            return $result;
        } catch (\Throwable $e) {
            if ($this->level > 0) {
                $this->rollback();
            }
            throw $e;
        }
    }

    public function level(): int
    {
        return $this->level;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.transaction', version: '0.1.0', name: 'Transaction', persianName: 'تراکنش', layer: 2, phase: 230, group: 'persistence', dependsOn: ['engine.database']);
    }
}
