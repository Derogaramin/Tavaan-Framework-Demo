<?php

declare(strict_types=1);

namespace Tavaan\Engines\Observability;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۳۶ — Audit Trail: زنجیرهٔ ممیزی هش‌متصل (phase 480، observability).
 *
 * هر رکورد به هش رکورد قبل متصل است (tamper-evident)؛
 * دستکاری هر رکورد = زنجیره نامعتبر در verifyChain.
 * وابستگی: engine.logger، engine.audit.
 */
final class AuditTrailEngine extends AbstractEngine
{
    private const GENESIS = 'tavaan-genesis';

    /** @var list<array{seq:int, prev:string, hash:string, event:string, actor:string, payload:array<string, mixed>, at:string}> */
    private array $chain = [];

    /** افزودن رکورد متصل به زنجیره؛ هش رکورد را برمی‌گرداند. @param array<string, mixed> $payload */
    public function append(string $event, string $actor, array $payload = []): string
    {
        $seq = count($this->chain) + 1;
        $prev = $seq === 1 ? self::GENESIS : $this->chain[$seq - 2]['hash'];
        $entry = ['seq' => $seq, 'prev' => $prev, 'hash' => '', 'event' => $event, 'actor' => $actor, 'payload' => $payload, 'at' => date('c')];
        $entry['hash'] = $this->computeHash($entry);
        $this->chain[] = $entry;

        return $entry['hash'];
    }

    /** @return list<array{seq:int, prev:string, hash:string, event:string, actor:string, payload:array<string, mixed>, at:string}> */
    public function entries(): array
    {
        return $this->chain;
    }

    /** اعتبارسنجی یکپارچگی زنجیره (دستکاری‌پذیری صفر). */
    public function verifyChain(): bool
    {
        $prev = self::GENESIS;
        foreach ($this->chain as $entry) {
            if ($entry['prev'] !== $prev) {
                return false;
            }
            if ($entry['hash'] !== $this->computeHash($entry)) {
                return false;
            }
            $prev = $entry['hash'];
        }

        return true;
    }

    public function length(): int
    {
        return count($this->chain);
    }

    /** @param array{seq:int, prev:string, hash:string, event:string, actor:string, payload:array<string, mixed>, at:string} $entry */
    private function computeHash(array $entry): string
    {
        $body = $entry['seq'] . '|' . $entry['prev'] . '|' . $entry['event'] . '|' . $entry['actor'] . '|' . $entry['at'] . '|' . json_encode($entry['payload'], JSON_UNESCAPED_UNICODE);

        return hash('sha256', $body);
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.audit-trail', version: '0.1.0', name: 'Audit Trail', persianName: 'رد ممیزی', layer: 2, phase: 480, group: 'observability', dependsOn: ['engine.logger', 'engine.audit']);
    }
}
