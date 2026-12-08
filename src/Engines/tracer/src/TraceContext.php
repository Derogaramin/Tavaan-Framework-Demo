<?php

declare(strict_types=1);

namespace Tavaan\Engines\Tracer;

/**
 * بافت ردیابی W3C — شیء مقدار تغییرناپذیر (موتور ۳۵).
 *
 * قالب W3C Trace Context: `00-<traceId(32hex)>-<spanId(16hex)>-<flags(2hex)>`.
 * تزریق/استخراج از سرگردهای توزیع‌شده برای هم‌پیوندی spanها در فرایندهای گوناگون.
 */
final readonly class TraceContext
{
    public function __construct(
        public string $traceId,
        public string $spanId,
        public string $flags = '01',
    ) {}

    /** سرگرد W3C کانونیک: `00-<trace>-<span>-<flags>`. */
    public function header(): string
    {
        return '00-' . $this->traceId . '-' . $this->spanId . '-' . $this->flags;
    }

    /**
     * تجزیهٔ سرگرد W3C → TraceContext؛ نامعتبر → TracerEngineException.
     */
    public static function parse(string $header): self
    {
        if (!preg_match('/^00-([0-9a-f]{32})-([0-9a-f]{16})-([0-9a-f]{2})$/i', $header, $m)) {
            Exceptions\TracerEngineException::raise(
                'سرگرد W3C نامعتبر — invalid W3C trace context header: ' . $header,
                ['header' => $header],
            );
        }

        return new self(strtolower($m[1]), strtolower($m[2]), strtolower($m[3]));
    }
}
