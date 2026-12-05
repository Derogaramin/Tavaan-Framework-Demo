<?php

declare(strict_types=1);

namespace Tavaan\Engines\FlashMessages;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۰۴ — Flash Messages: پیام‌های گذرا (phase 570، presentation).
 *
 * flash(type, message) → take() همه را می‌گیرد و پاک می‌کند.
 * وابستگی: engine.session، engine.view.
 */
final class FlashMessagesEngine extends AbstractEngine
{
    /** @var array<string, list<string>> */
    private array $messages = [];

    public function flash(string $type, string $message): void
    {
        $this->messages[$type][] = $message;
    }

    /** @return array<string, list<string>> */
    public function take(): array
    {
        $messages = $this->messages;
        $this->messages = [];

        return $messages;
    }

    public function count(): int
    {
        return array_sum(array_map('count', $this->messages));
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.flash-messages', version: '0.1.0', name: 'Flash Messages', persianName: 'پیام‌های گذرا', layer: 2, phase: 570, group: 'presentation', dependsOn: ['engine.session', 'engine.view']);
    }
}
