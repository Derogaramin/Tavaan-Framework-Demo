<?php

declare(strict_types=1);

namespace Tavaan\Engines\ErrorHandler;

/**
 * گزینهٔ‌های موتور ErrorHandler — شیء مقدار تغییرناپذیر.
 */
final readonly class ErrorHandlerOptions implements ErrorHandlerOptionsContract
{
    public function __construct(
        public bool $convertErrors = true,
        public ?string $logPath = null,
    ) {}

    /** @param array<string, mixed> $opts */
    public static function fromArray(array $opts): self
    {
        return new self(
            convertErrors: (bool) ($opts['convert_errors'] ?? true),
            logPath: isset($opts['log_path']) && $opts['log_path'] !== null ? (string) $opts['log_path'] : null,
        );
    }

    public function convertErrors(): bool
    {
        return $this->convertErrors;
    }
}
