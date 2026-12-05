<?php

declare(strict_types=1);

namespace Tavaan\Engines;

use Tavaan\Contracts\Kernel\ErrorhandlerContract;
use Tavaan\Contracts\LifecycleContract;
use Tavaan\Contracts\Manifest;
use Tavaan\Exception\Engine\Boot as EngineBoot;
use Tavaan\Exception\Engine\Shutdown as EngineShutdown;
use Tavaan\Exception\Runtime\PhpError;
use Tavaan\Exception\TavaanException;

/**
 * موتور ۱ — ErrorHandler: مدیریت خطای مرکزی (layer 0، phase 0، group kernel).
 *
 * رفتار (طبق 05-behavior + قاعدهٔ «هیچ silent failure مجاز نیست»):
 * خطاهای خام PHP (warning/notice/error) به TavaanException ترجمه و پرتاب
 * می‌شوند؛ خطای خام هرگز به لایهٔ بالا نمی‌رسد.
 */
final class ErrorHandler implements ErrorhandlerContract
{
    private string $state = LifecycleContract::STATE_NEW;
    private bool $installed = false;
    private ?TavaanException $lastException = null;

    public function register(): void
    {
        if ($this->state !== LifecycleContract::STATE_NEW && $this->state !== LifecycleContract::STATE_REGISTERED) {
            EngineBoot::raise('register فقط از حالت new مجاز است — register only allowed from new', ['state' => $this->state]);
        }
        $this->state = LifecycleContract::STATE_REGISTERED;
    }

    public function boot(): void
    {
        if ($this->state !== LifecycleContract::STATE_REGISTERED) {
            EngineBoot::raise('بوت بدون register مجاز نیست — boot before register', ['state' => $this->state]);
        }
        if (!$this->installed) {
            set_error_handler($this->errorHandler(...));
            $this->installed = true;
        }
        $this->state = LifecycleContract::STATE_BOOTED;
    }

    public function shutdown(): void
    {
        if ($this->state !== LifecycleContract::STATE_BOOTED) {
            EngineShutdown::raise('خاموشی فقط از حالت booted مجاز است — shutdown only from booted', ['state' => $this->state]);
        }
        if ($this->installed) {
            restore_error_handler();
            $this->installed = false;
        }
        $this->state = LifecycleContract::STATE_SHUTDOWN;
    }

    public function isHealthy(): bool
    {
        return $this->state === LifecycleContract::STATE_BOOTED && $this->installed;
    }

    public function state(): string
    {
        return $this->state;
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.errorhandler',
            version: '0.1.0',
            name: 'ErrorHandler',
            persianName: 'مدیریت خطا',
            contract: 'ErrorhandlerContract',
            layer: 0,
            phase: 0,
            group: 'kernel',
        );
    }

    /** آخرین استثنای ترجمه‌شده (برای پایش؛ هرگز خام نیست). */
    public function lastException(): ?TavaanException
    {
        return $this->lastException;
    }

    /** تبدیل خطای خام PHP به استثنا نوع‌دار Tavaan (هرگز خاموش نیست). */
    private function errorHandler(int $severity, string $message, string $file = '', int $line = 0): never
    {
        $translated = new PhpError(
            sprintf('%s در %s:%d — %s', $this->severityName($severity), $file !== '' ? basename($file) : '?', $line, $message),
            ['severity' => $severity, 'file' => $file, 'line' => $line],
        );
        $this->lastException = $translated;
        throw $translated;
    }

    private function severityName(int $severity): string
    {
        return match (true) {
            ($severity & \E_ERROR) !== 0      => 'خطا (error)',
            ($severity & \E_WARNING) !== 0    => 'هشدار (warning)',
            ($severity & \E_NOTICE) !== 0     => 'توجه (notice)',
            ($severity & \E_DEPRECATED) !== 0 => 'منسوخ (deprecated)',
            default                           => 'خطای ناشناخته',
        };
    }
}
