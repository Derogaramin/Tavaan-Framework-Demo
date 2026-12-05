<?php

declare(strict_types=1);

namespace Tavaan\Engines\Presentation;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۳۹ — Response: پاسخ HTTP نوع‌دار (phase 510، presentation).
 *
 * ساخت پاسخ با وضعیت/هدر/بدنه و رندر رشته‌ای استاندارد.
 */
final class ResponseEngine extends AbstractEngine
{
    /** @param array<string, string> $headers */
    public function __construct(
        private readonly int $status = 200,
        private readonly string $body = '',
        private readonly array $headers = [],
    ) {}

    public static function make(int $status, string $body, array $headers = []): self
    {
        return new self($status, $body, array_change_key_case($headers, \CASE_LOWER));
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): string
    {
        return $this->body;
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    /** پاسخ تازه با هدر افزوده (تغییرناپذیری). */
    public function withHeader(string $name, string $value): self
    {
        $headers = $this->headers;
        $headers[strtolower($name)] = $value;

        return new self($this->status, $this->body, $headers);
    }

    public function json(array|\JsonSerializable $data, int $status = 200): self
    {
        return new self($status, json_encode($data, JSON_UNESCAPED_UNICODE) ?: '{}', ['content-type' => 'application/json']);
    }

    public function render(): string
    {
        $lines = ["HTTP/1.1 {$this->status}"];
        foreach ($this->headers as $name => $value) {
            $lines[] = ucfirst($name) . ': ' . $value;
        }
        $lines[] = '';
        $lines[] = $this->body;

        return implode("\r\n", $lines);
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.response', version: '0.1.0', name: 'Response', persianName: 'پاسخ', layer: 2, phase: 510, group: 'presentation', dependsOn: []);
    }
}
