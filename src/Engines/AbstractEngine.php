<?php

declare(strict_types=1);

namespace Tavaan\Engines;

use Tavaan\Contracts\EngineContract;
use Tavaan\Contracts\LifecycleContract;
use Tavaan\Contracts\Manifest;
use Tavaan\Exception\Engine\Boot as EngineBoot;
use Tavaan\Exception\Engine\Shutdown as EngineShutdown;

/**
 * کلاس پایهٔ موتورها — چرخهٔ عمر قطعی register → boot → عملیات → shutdown مرکزی.
 *
 * قاعدهٔ حالت: boot فقط از registered؛ shutdown فقط از booted؛
 * زیرکلاس فقط doBoot/doShutdown/isHealthyCheck/manifest را پیاده می‌کند.
 */
abstract class AbstractEngine implements EngineContract
{
    protected string $state = LifecycleContract::STATE_NEW;

    final public function register(): void
    {
        if ($this->state !== LifecycleContract::STATE_NEW && $this->state !== LifecycleContract::STATE_REGISTERED) {
            EngineBoot::raise('register فقط از حالت new مجاز است — register only from new', ['engine' => static::class, 'state' => $this->state]);
        }
        $this->state = LifecycleContract::STATE_REGISTERED;
    }

    final public function boot(): void
    {
        if ($this->state !== LifecycleContract::STATE_REGISTERED) {
            EngineBoot::raise('بوت بدون register مجاز نیست — boot before register', ['engine' => static::class, 'state' => $this->state]);
        }
        $this->doBoot();
        $this->state = LifecycleContract::STATE_BOOTED;
    }

    final public function shutdown(): void
    {
        if ($this->state !== LifecycleContract::STATE_BOOTED) {
            EngineShutdown::raise('خاموشی فقط از حالت booted مجاز است — shutdown only from booted', ['engine' => static::class, 'state' => $this->state]);
        }
        $this->doShutdown();
        $this->state = LifecycleContract::STATE_SHUTDOWN;
    }

    final public function state(): string
    {
        return $this->state;
    }

    final public function isHealthy(): bool
    {
        return $this->state === LifecycleContract::STATE_BOOTED && $this->isHealthyCheck();
    }

    protected function isHealthyCheck(): bool
    {
        return true;
    }

    protected function doBoot(): void
    {
    }

    protected function doShutdown(): void
    {
    }

    /**
     * شناسهٔ DOC یکتای مستندات (DOC-ENG-NNN) — از عدد مانیفست رسمی.
     * پلِ ردیابی میان id موتور و شناسهٔ مستندات Tavaan.
     */
    public function docId(): string
    {
        return \Tavaan\Manifest\DocId::forEngineId($this->manifest()->id);
    }

    abstract public function manifest(): Manifest;
}