<?php

declare(strict_types=1);

namespace Tavaan\Engines\Fixture;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Database\DatabaseEngine;
use Tavaan\Engines\Fixture\Exceptions\FixtureEngineException;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\Transaction\TransactionEngine;
use Tavaan\Exception\Infrastructure\FileNotFound;

/**
 * موتور ۸۸ — Fixture: ذخیره و بازیابی دادهٔ تست تکرارپذیر (phase 1030، testing).
 *
 * HIGH: بارگذاری از فایل با PathGuard (load('../../etc/passwd') → PathTraversal)؛
 * seeding پایگاه‌داده با prepared statements (مقادیر SQL-metachar به‌صورت literal،
 * بدون تزریق)؛ teardown با rollback تراکنشی (ایزوله‌سازی تست). پیام استثنای get
 * از \r\n\t پاک می‌شود (رفع تزریق لاگ). وابستگی: FileEngine (الزامی برای load)،
 * DatabaseEngine/Transaction اختیاری (graceful degradation).
 */
final class FixtureEngine extends AbstractEngine
{
    /** @var array<string, mixed> */
    private array $fixtures = [];

    private bool $txOpen = false;

    public function __construct(
        private readonly ?FileEngine $file = null,
        private readonly ?DatabaseEngine $database = null,
        private readonly ?TransactionEngine $transaction = null,
    ) {
    }

    public function set(string $name, mixed $data): void
    {
        $this->fixtures[$name] = $data;
    }

    public function get(string $name): mixed
    {
        if (!isset($this->fixtures[$name])) {
            $clean = str_replace(["\r", "\n", "\t"], ' ', $name);
            FixtureEngineException::raise('فیچر یافت نشد — fixture not found: ' . $clean, ['fixture' => $clean]);
        }

        return $this->fixtures[$name];
    }

    public function has(string $name): bool
    {
        return isset($this->fixtures[$name]);
    }

    public function clear(): void
    {
        $this->fixtures = [];
    }

    /** بارگذاری فایل فیچر با PathGuard (JSON). */
    public function load(string $relativePath): FixtureSet
    {
        if ($this->file === null) {
            FixtureEngineException::raise('FileEngine تزریق نشده — load unavailable', ['path' => basename($relativePath)]);
        }
        $content = $this->file->read($relativePath); // PathGuard + FileNotFound
        $rows = $this->parse($content);
        $name = pathinfo($relativePath, \PATHINFO_FILENAME);

        return new FixtureSet($name, '', $rows, $relativePath, time());
    }

    /** @param list<array<string, mixed>> $raw */
    public function fromRows(string $name, string $table, array $raw): FixtureSet
    {
        $rows = array_map(static fn (array $r): FixtureRow => new FixtureRow($r), $raw);

        return new FixtureSet($name, $table, $rows, null, time());
    }

    /** seeding با prepared statements؛ تراکنش باز می‌ماند برای teardown rollback. */
    public function seed(string $table, FixtureSet $set): int
    {
        if ($this->database === null) {
            FixtureEngineException::raise('DatabaseEngine تزریق نشده — seed unavailable', ['table' => $table]);
        }
        $inTxn = $this->beginIfTxn();
        try {
            $count = 0;
            foreach ($set->rows as $row) {
                $count += $this->insertRow($table, $row);
            }

            return $count;
        } catch (\Throwable $e) {
            if ($inTxn) {
                $this->safeRollback();
            }
            throw $e;
        }
    }

    /** teardown: تراکنش باز → rollback؛ وگرنه clear. Idempotent. */
    public function teardown(): void
    {
        if ($this->txOpen) {
            $this->safeRollback();

            return;
        }
        $this->clear();
    }

    /** @return list<FixtureRow> */
    private function parse(string $content): array
    {
        $data = json_decode($content, true);
        if (!is_array($data)) {
            FixtureEngineException::raise('فایل فیچر JSON نامعتبر — invalid fixture JSON', []);
        }
        $rows = [];
        foreach ($data as $row) {
            if (!is_array($row)) {
                FixtureEngineException::raise('ردیف فیچر نامعتبر — invalid fixture row', []);
            }
            $rows[] = new FixtureRow($row);
        }

        return $rows;
    }

    private function insertRow(string $table, FixtureRow $row): int
    {
        $cols = array_keys($row->data);
        $colList = implode(',', array_map(fn (string $c): string => $this->database->quoteIdentifier($c), $cols));
        $placeholders = implode(',', array_fill(0, count($cols), '?'));
        $sql = 'INSERT INTO ' . $this->database->quoteIdentifier($table) . ' (' . $colList . ') VALUES (' . $placeholders . ')';

        return $this->database->execute($sql, array_values($row->data));
    }

    private function beginIfTxn(): bool
    {
        if ($this->transaction !== null && !$this->txOpen) {
            $this->transaction->begin();
            $this->txOpen = true;

            return true;
        }

        return false;
    }

    private function safeRollback(): void
    {
        if ($this->transaction === null) {
            return;
        }
        try {
            $this->transaction->rollback();
        } catch (\Throwable) {
            // بهترین تلاش — سطح ریست می‌شود تا نشت نشود
        } finally {
            $this->txOpen = false;
        }
    }

    protected function isHealthyCheck(): bool
    {
        return $this->file?->isHealthy() ?? true;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.fixture',
            version: '0.1.0',
            name: 'Fixture',
            persianName: 'فیچر',
            contract: 'EngineContract',
            layer: 1,
            phase: 1030,
            group: 'testing',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: ['engine.file'],
            swappable: false,
            minImplementations: 1,
        );
    }
}
