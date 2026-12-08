<?php

declare(strict_types=1);

namespace Tavaan\Engines\Tracer;

/**
 * نمونه‌گیر ردیابی — شیء مقدار تغییرناپذیر (موتور ۳۵).
 *
 * تصمیم‌گیری دربارهٔ ضبط شدن یک span: AlwaysOn (همه)، AlwaysOff (هیچ)،
 * Probabilistic (نسبت 0.0..1.0). در محیط پرترافیک، نمونه‌گیری از رشد نامحدود
 * spanها جلوگیری می‌کند.
 */
final readonly class Sampler
{
    public const ALWAYS_ON = 'always_on';
    public const ALWAYS_OFF = 'always_off';
    public const PROBABILISTIC = 'probabilistic';

    public function __construct(
        public string $type,
        public float $ratio = 1.0,
    ) {}

    public static function alwaysOn(): self
    {
        return new self(self::ALWAYS_ON, 1.0);
    }

    public static function alwaysOff(): self
    {
        return new self(self::ALWAYS_OFF, 0.0);
    }

    /**
     * @param float $ratio 0.0..1.0
     */
    public static function probabilistic(float $ratio): self
    {
        if ($ratio < 0.0 || $ratio > 1.0) {
            Exceptions\TracerEngineException::raise(
                'نسبت نمونه‌گیر خارج بازه — sampler ratio out of range: ' . $ratio,
                ['ratio' => $ratio],
            );
        }

        return new self(self::PROBABILISTIC, $ratio);
    }

    /** آیا این span باید ضبط شود؟ */
    public function shouldSample(): bool
    {
        return match ($this->type) {
            self::ALWAYS_ON => true,
            self::ALWAYS_OFF => false,
            self::PROBABILISTIC => mt_rand() / mt_getrandmax() < $this->ratio,
            default => true,
        };
    }
}
