<?php

declare(strict_types=1);

namespace Tavaan\Engines\PersianPost;

use Tavaan\Engines\HttpClient\HttpTransport;
use Tavaan\Engines\PersianPost\Exceptions\PersianPostEngineException;

/**
 * درایور پست ایران — رهگیری واقعی + برآورد پستی با HttpClient.
 * کد رهگیری اعتبارسنجی می‌شود (۱۳-۲۰ رقم/حرف‌عددی)؛ هیچ توکن پیش‌فرضی.
 */
final class IranPostDriver implements PostDriverContract
{
    /** @var array<string, int> نرخ پایهٔ پستی (ریال/گرم) به‌ازای نوع خدمت */
    private const SERVICE_BASE_RATE = [
        'ordinary'  => 500,    // عادی
        'express'   => 1500,   // سریع
        'special'   => 3000,   // ویژه
        'pishtaz'   => 2200,   // پیشتاز
        'sepidhe'   => 4000,   // سپیده
    ];

    public function __construct(
        private readonly HttpTransport $http,
        private readonly PostConfig $config,
    ) {
    }

    public function name(): string
    {
        return 'iran-post';
    }

    public function track(string $trackingCode): TrackingResult
    {
        $this->assertTrackingCode($trackingCode);
        $url = $this->config->baseUrl . '/tracking/' . rawurlencode($trackingCode);
        $resp = $this->http->get($url, ['Authorization' => 'Bearer ' . $this->config->token]);
        $data = $this->decodeBody($resp['body'] ?? '{}');
        $events = $this->extractEvents($data['events'] ?? []);
        $status = (string) ($data['status'] ?? 'در حال ارسال');
        $delivered = (bool) ($data['delivered'] ?? false);

        return new TrackingResult($trackingCode, $status, $delivered, $events);
    }

    public function calculatePostage(int $weightGrams, string $serviceType, string $originPostal, string $destPostal): PostageQuote
    {
        if ($weightGrams <= 0) {
            PersianPostEngineException::raise(
                'وزن نامعتبر — invalid weight: ' . $weightGrams,
                ['weight' => $weightGrams],
            );
        }
        $rate = self::SERVICE_BASE_RATE[$serviceType] ?? self::SERVICE_BASE_RATE['ordinary'];
        // هزینه = نرخ × وزن + پایهٔ ثابت + جریمهٔ فاصلهٔ کدپستی.
        $distanceFee = $this->distanceFee($originPostal, $destPostal);
        $cost = ($rate * $weightGrams) + 5000 + $distanceFee;

        return new PostageQuote($weightGrams, $serviceType, $originPostal, $destPostal, $cost);
    }

    // ==== کرانه‌ها و کمکی‌ها ====

    private function assertTrackingCode(string $code): void
    {
        // پست ایران: ۱۳-۲۰ رقم یا حرف‌عددی (R/P پیشوند اختیاری).
        if ($code === '' || !preg_match('/^[A-Za-z0-9]{13,20}$/', $code)) {
            PersianPostEngineException::raise(
                'کد رهگیری نامعتبر — invalid tracking code: ' . $code,
                ['code' => $code],
            );
        }
    }

    private function distanceFee(string $origin, string $dest): int
    {
        // جریمهٔ ساده بر اساس اختلاف ارقام کدپستی (نمایندهٔ فاصلهٔ تقریبی).
        $diff = abs((int) substr($origin, 0, 2) - (int) substr($dest, 0, 2));

        return $diff * 1000;
    }

    /** @param list<mixed> $events */
    private function extractEvents(array $events): array
    {
        $out = [];
        foreach ($events as $event) {
            if (!is_array($event)) {
                continue;
            }
            $out[] = [
                'at' => (string) ($event['at'] ?? ''),
                'city' => (string) ($event['city'] ?? ''),
                'description' => (string) ($event['description'] ?? ''),
            ];
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private function decodeBody(string $body): array
    {
        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : [];
    }
}
