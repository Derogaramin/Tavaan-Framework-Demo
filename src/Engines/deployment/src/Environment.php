<?php

declare(strict_types=1);

namespace Tavaan\Engines\Deployment;

/**
 * محیط استقرار — enum (موتور ۱۲۴).
 *
 * dev < staging < prod. قواعد ترقی: تنها به سمت بالا (dev→staging→prod) مجاز
 * است؛ تنزل (prod→dev، staging→dev) رد می‌شود تا جلوگیری از بازنویسی prod با
 * کد dev شود.
 */
enum Environment: string
{
    case Dev = 'dev';
    case Staging = 'staging';
    case Prod = 'prod';

    public function rank(): int
    {
        return match ($this) {
            self::Dev => 0,
            self::Staging => 1,
            self::Prod => 2,
        };
    }

    /** آیا ترقی از این محیط به هدف مجاز است؟ (تنها رو به بالا) */
    public function canPromoteTo(Environment $target): bool
    {
        return $target->rank() >= $this->rank();
    }

    public static function fromString(string $value): self
    {
        return match ($value) {
            'dev', 'development' => self::Dev,
            'staging' => self::Staging,
            'prod', 'production' => self::Prod,
            default => Exceptions\DeploymentEngineException::raise(
                'محیط نامعتبر — invalid environment: ' . $value,
                ['environment' => $value],
            ),
        };
    }
}
