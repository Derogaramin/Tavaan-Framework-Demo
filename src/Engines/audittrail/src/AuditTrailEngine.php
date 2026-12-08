<?php

declare(strict_types=1);

namespace Tavaan\Engines\AuditTrail;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Audit\AuditEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Engines\File\FileEngine;
use Tavaan\Engines\Hashing\HashingEngine;
use Tavaan\Engines\Logger\LoggerEngine;

/**
 * موتور ۳۶ — Audit Trail: زنجیرهٔ ممیزی هش‌متصل (phase 480، observability).
 *
 * هر رکورد به هش رکورد قبل متصل است (tamper-evident)؛ دستکاری هر رکورد =
 * زنجیرهٔ نامعتبر در verifyChain. هش از HashingEngine (SRP)، مهر زمان از
 * ClockEngine (قطعی در تست). بار با Redactor پنهان می‌شود. با FileEngine به‌صورت
 * append-only (audit/chain.jsonl) پایدار می‌شود. با LoggerEngine/AuditEngine
 * هدایت می‌شود. verifyChain شامل تشخیص شکاف seq است.
 *
 * وابستگی: engine.hashing، engine.clock، engine.logger، engine.audit.
 */
final class AuditTrailEngine extends AbstractEngine
{
    private const GENESIS = 'tavaan-genesis';
    private const CHAIN_FILE = 'audit/chain.jsonl';

    /** @var list<array{seq:int, prev:string, hash:string, event:string, actor:string, payload:array<string, mixed>, at:string}> زنجیره (ذخیرهٔ آرایه‌ای برای هم‌سازی تست) */
    private array $chain = [];

    public function __construct(
        private readonly HashingEngine $hashing,
        private readonly ClockEngine $clock,
        private readonly ?LoggerEngine $logger = null,
        private readonly ?AuditEngine $audit = null,
        private readonly ?FileEngine $file = null,
        private readonly ?Redactor $redactor = null,
    ) {}

    /**
     * افزودن رکورد متصل به زنجیره؛ هش رکورد را برمی‌گرداند. @param array<string, mixed> $payload
     *
     * رکورد به‌صورت AuditRecord ساخته می‌شود (canonical) ولی به‌فرم آرایه‌ای در
     * زنجیره ذخیره می‌شود تا بازرسی/تزریق تست (reflection) هم‌ساز بماند.
     */
    public function append(string $event, string $actor, array $payload = []): string
    {
        $payload = $this->redact($payload);
        // گروه ۹ M-1: موتور تازه با فایل پر از رکورد ولی زنجیرهٔ درون‌حافظه‌ای خالی
        // نباید seq=1/prev=GENESIS بنویسد (false-negative در verifyChain). پیش از
        // محاسبهٔ seq/prev زنجیره از فایل بذر می‌شود.
        if ($this->chain === [] && $this->file !== null) {
            $this->chain = $this->readFromFile();
        }
        $seq = count($this->chain) + 1;
        $prev = $seq === 1 ? self::GENESIS : $this->chain[$seq - 2]['hash'];
        $at = $this->clock->nowUtc()->format('c');
        $hash = $this->computeHash($seq, $prev, $event, $actor, $at, $payload);
        $record = new AuditRecord($seq, $prev, $hash, $event, $actor, $payload, $at);
        $this->chain[] = $record->toArray();
        $this->persist($record);
        $this->forward($record);

        return $hash;
    }

    /** @return list<array{seq:int, prev:string, hash:string, event:string, actor:string, payload:array<string, mixed>, at:string}> */
    public function entries(): array
    {
        return $this->chain;
    }

    /** @return list<AuditRecord> رکوردها به‌فرم تغییرناپذیر (ساخته‌شده از زنجیره). */
    public function records(): array
    {
        return array_map(
            static fn (array $e): AuditRecord => new AuditRecord(
                $e['seq'],
                $e['prev'],
                $e['hash'],
                $e['event'],
                $e['actor'],
                $e['payload'],
                $e['at'],
            ),
            $this->chain,
        );
    }

    /**
     * اعتبارسنجی یکپارچگی زنجیره: پیوند prev، هش، و شکاف seq.
     * اگر FileEngine تزریق‌شده باشد، از فایل پایدار می‌خواند (در غیر اینصورت حافظه).
     */
    public function verifyChain(): bool
    {
        $entries = $this->file !== null ? $this->readFromFile() : $this->entries();
        $prev = self::GENESIS;
        $expectedSeq = 1;
        foreach ($entries as $entry) {
            if ($entry['prev'] !== $prev) {
                return false;
            }
            if ($entry['hash'] !== $this->computeHash($entry['seq'], $entry['prev'], $entry['event'], $entry['actor'], $entry['at'], $entry['payload'])) {
                return false;
            }
            if ($entry['seq'] !== $expectedSeq) {
                return false;
            }
            $prev = $entry['hash'];
            $expectedSeq++;
        }

        return true;
    }

    public function length(): int
    {
        return count($this->chain);
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.audit-trail',
            version: '0.1.0',
            name: 'Audit Trail',
            persianName: 'رد ممیزی',
            layer: 2,
            phase: 480,
            group: 'observability',
            dependsOn: ['engine.hashing', 'engine.clock', 'engine.logger', 'engine.audit'],
        );
    }

    /** پنهان‌کردن بار اگر Redactor تزریق‌شده باشد. @param array<string, mixed> $payload @return array<string, mixed> */
    private function redact(array $payload): array
    {
        return $this->redactor !== null ? $this->redactor->redact($payload) : $payload;
    }

    /** پایدارسازی append-only اگر FileEngine تزریق‌شده باشد. */
    private function persist(AuditRecord $record): void
    {
        if ($this->file === null) {
            return;
        }
        $this->file->append(self::CHAIN_FILE, json_encode($record->toArray(), JSON_UNESCAPED_UNICODE) . "\n");
    }

    /** هدایت به Logger و Audit (mirror الگوی موتور ۳۰). */
    private function forward(AuditRecord $record): void
    {
        $context = ['seq' => $record->seq, 'actor' => $record->actor, 'hash' => $record->hash];
        $this->logger?->log('info', 'audit-trail.' . $record->event, $context);
        $this->audit?->record($record->event, 'info', $record->payload);
    }

    /** هش رکورد: sha256(seq|prev|event|actor|at|json(payload)) از HashingEngine. @param array<string, mixed> $payload */
    private function computeHash(int $seq, string $prev, string $event, string $actor, string $at, array $payload): string
    {
        $body = $seq . '|' . $prev . '|' . $event . '|' . $actor . '|' . $at . '|' . json_encode($payload, JSON_UNESCAPED_UNICODE);

        return $this->hashing->sha256($body);
    }

    /** @return list<array{seq:int, prev:string, hash:string, event:string, actor:string, payload:array<string, mixed>, at:string}> */
    private function readFromFile(): array
    {
        if (!$this->file->exists(self::CHAIN_FILE)) {
            return [];
        }
        $content = $this->file->read(self::CHAIN_FILE);
        $entries = [];
        foreach (explode("\n", $content) as $line) {
            if ($line === '') {
                continue;
            }
            $decoded = json_decode($line, true);
            if (is_array($decoded)) {
                $entries[] = $decoded;
            }
        }

        return $entries;
    }
}
