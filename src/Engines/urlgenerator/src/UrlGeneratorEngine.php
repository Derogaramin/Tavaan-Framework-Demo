<?php

declare(strict_types=1);

namespace Tavaan\Engines\UrlGenerator;
use Tavaan\Engines\Router\RouterEngine;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۱۰۱ — URL Generator: تولید نشانی مسیر نام‌دار (phase 535، presentation).
 *
 * وابستگی: engine.router.
 */
final class UrlGeneratorEngine extends AbstractEngine
{
    /** @var array<string, array{pattern:string, method:string}> */
    private array $named = [];

    public function __construct(private readonly RouterEngine $router)
    {
    }

    /** ثبت مسیر نام‌دار (هم‌زمان در Router). */
    public function registerRoute(string $method, string $pattern, string $name): void
    {
        $this->router->add($method, $pattern, $name);
        $this->named[$name] = ['pattern' => $pattern, 'method' => strtoupper($method)];
    }

    /** @param array<string, string|int> $params */
    public function route(string $name, array $params = []): string
    {
        if (!isset($this->named[$name])) {
            \Tavaan\Exception\RuntimeException::raise('مسیر نام‌دار نیست — unknown route name: ' . $name, ['name' => $name]);
        }
        $url = $this->named[$name]['pattern'];
        foreach ($params as $key => $value) {
            $url = str_replace('{' . $key . '}', rawurlencode((string) $value), $url);
        }
        if (preg_match('/\{[a-zA-Z_]+\}/', $url) === 1) {
            \Tavaan\Exception\RuntimeException::raise('پارامتر مسیر کامل نشد — missing route params: ' . $url, ['url' => $url]);
        }

        return $url;
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.url-generator', version: '0.1.0', name: 'URL Generator', persianName: 'مولد نشانی', layer: 2, phase: 535, group: 'presentation', dependsOn: ['engine.router']);
    }
}
