<?php

declare(strict_types=1);

namespace Tavaan\Engines\AuditTrail;

/**
 * رکورد ممیزی — شیء مقدار تغییرناپذیر (موتور ۳۶).
 *
 * هر رکورد در زنجیرهٔ هش‌متصل: seq، prev (هش رکورد قبل)، hash (هش خود)،
 * event، actor، payload (پنهان‌شده توسط Redactor)، at (ISO-8601 از ClockEngine).
 */
final readonly class AuditRecord
{
    /**
     * @param int $seq      شمارهٔ ترتیبی (۱-پایه)
     * @param string $prev  هش رکورد قبل (یا GENESIS برای رکورد اول)
     * @param string $hash  هش این رکورد
     * @param string $event نوع رخداد
     * @param string $actor  بازیگر (کاربر/سیستم)
     * @param array<string, mixed> $payload بار (پنهان‌شده)
     * @param string $at    مهر زمانی ISO-8601 از ClockEngine::nowUtc()
     */
    public function __construct(
        public int $seq,
        public string $prev,
        public string $hash,
        public string $event,
        public string $actor,
        public array $payload,
        public string $at,
    ) {}

    /** @return array{seq:int, prev:string, hash:string, event:string, actor:string, payload:array<string, mixed>, at:string} */
    public function toArray(): array
    {
        return [
            'seq' => $this->seq,
            'prev' => $this->prev,
            'hash' => $this->hash,
            'event' => $this->event,
            'actor' => $this->actor,
            'payload' => $this->payload,
            'at' => $this->at,
        ];
    }
}
