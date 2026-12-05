<?php

declare(strict_types=1);

namespace Tavaan\Engines\Security;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۳۱ — Session: جلسهٔ نوع‌دار (phase 400، security).
 *
 * start/regenerate/destroy + دادهٔ کلیدی؛ وابستگی: engine.cache.
 */
final class SessionEngine extends AbstractEngine
{
    /** @var array<string, array<string, mixed>> */
    private array $store = [];
    private string $currentId = '';

    public function start(): string
    {
        $this->currentId = bin2hex(random_bytes(16));
        $this->store[$this->currentId] = [];

        return $this->currentId;
    }

    public function id(): string
    {
        if ($this->currentId === '') {
            \Tavaan\Exception\AccessException::raise('جلسه آغاز نشده — session not started', []);
        }

        return $this->currentId;
    }

    public function set(string $key, mixed $value): void
    {
        $this->store[$this->id()][$key] = $value;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->store[$this->id()][$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->store[$this->id()] ?? []);
    }

    public function remove(string $key): void
    {
        unset($this->store[$this->id()][$key]);
    }

    /** بازتولید شناسه (ضد session fixation) با انتقال داده. */
    public function regenerate(): string
    {
        $data = $this->store[$this->id()] ?? [];
        unset($this->store[$this->currentId]);
        $this->currentId = bin2hex(random_bytes(16));
        $this->store[$this->currentId] = $data;

        return $this->currentId;
    }

    public function destroy(): void
    {
        unset($this->store[$this->id()]);
        $this->currentId = '';
    }

    public function exists(string $sessionId): bool
    {
        return isset($this->store[$sessionId]);
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.session', version: '0.1.0', name: 'Session', persianName: 'جلسه', layer: 2, phase: 400, group: 'security', dependsOn: ['engine.cache']);
    }
}
