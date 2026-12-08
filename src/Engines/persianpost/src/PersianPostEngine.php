<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPost;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\HttpClient\HttpTransport;
use Tavaan\Engines\Secret\SecretEngine;
use Tavaan\Exception\InfrastructureException;

/**
 * موتور ۸۳ — Persian Post: پست فارسی با درایور قابل‌تعویض (پست ایران).
 *
 * HIGH (گروه ۸): رهگیری واقعی با HttpClient؛ کد رهگیری اعتبارسنجی می‌شود
 * (۱۳-۲۰ رقم/حرف‌عددی). `calculatePostage(weight, serviceType, origin, dest)`
 * برآورد پستی برمی‌گرداند (عادی/سریع/ویژه/پیشتاز/سپیده).
 * هیچ توکن پیش‌فرضی — از SecretEngine/PostConfig.
 *
 * phase 860، layer 2، group persian-first، profile shared+full، survival non-vital، swappable true.
 */
final class PersianPostEngine extends AbstractEngine
{
    /** @var array<string, PostDriverContract> */
    private array $drivers = [];

    public function __construct(
        private readonly HttpTransport $http,
        SecretEngine $secret,
        array $driverConfig,
    ) {
        unset($secret); // SecretEngine اعتبارِ رازها در caller؛ درایورها از PostConfig تغذیه می‌کنند.
        $this->buildDrivers($driverConfig);
    }

    public function registerDriver(PostDriverContract $driver): void
    {
        $this->drivers[$driver->name()] = $driver;
    }

    public function driver(string $name): PostDriverContract
    {
        if (!isset($this->drivers[$name])) {
            InfrastructureException::raise('درایور پست یافت نشد — post driver not found: ' . $name, ['driver' => $name]);
        }

        return $this->drivers[$name];
    }

    public function track(string $trackingCode): TrackingResult
    {
        return $this->driver('iran-post')->track($trackingCode);
    }

    public function calculatePostage(int $weightGrams, string $serviceType, string $originPostal, string $destPostal): PostageQuote
    {
        return $this->driver('iran-post')->calculatePostage($weightGrams, $serviceType, $originPostal, $destPostal);
    }

    public function driverCount(): int
    {
        return count($this->drivers);
    }

    protected function isHealthyCheck(): bool
    {
        return $this->drivers !== [];
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.persian-post',
            version: '0.1.0',
            name: 'Persian Post',
            persianName: 'پست فارسی',
            contract: 'EngineContract',
            layer: 2,
            phase: 860,
            group: 'persian-first',
            profile: ['shared', 'full'],
            survival: 'non-vital',
            dependsOn: ['engine.http-client', 'engine.secret'],
            swappable: true,
            minImplementations: 1,
        );
    }

    /**
     * @param array<string, array{name:string, base_url:string, token:string}> $driverConfig
     */
    private function buildDrivers(array $driverConfig): void
    {
        $cfg = $driverConfig['iran-post'] ?? null;
        if (!is_array($cfg) || !isset($cfg['base_url'], $cfg['token'])) {
            // بدون پیکربندی واقعی، درایور با baseUrl آزمون می‌سازد (آزمون HttpClient mock).
            $cfg = ['name' => 'iran-post', 'base_url' => 'https://api.post.ir/v1', 'token' => ''];
        }
        $config = new PostConfig(
            name: (string) ($cfg['name'] ?? 'iran-post'),
            baseUrl: (string) $cfg['base_url'],
            token: (string) $cfg['token'],
        );
        $this->registerDriver(new IranPostDriver($this->http, $config));
    }
}
