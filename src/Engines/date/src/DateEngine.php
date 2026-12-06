<?php

declare(strict_types=1);

namespace Tavaan\Engines\Date;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Exception\InfrastructureException;

/**
 * موتور 55 — Date: تاریخ (group utility، phase 180).
 *
 * جزء تک‌وظیفهٔ کاربردی هستهٔ گام ۲؛ چرخهٔ عمر قطعی register → boot → shutdown
 * از طریق AbstractEngine. مرجع مانیفست: مانیفست بسط‌یافتهٔ رسمی در Tavaan-Docs.
 */
final class DateEngine extends AbstractEngine
{
    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.date',
            version: '0.1.0',
            name: 'Date',
            persianName: 'تاریخ',
            contract: 'EngineContract',
            layer: 0,
            phase: 180,
            group: 'utility',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: ['engine.clock'],
            swappable: false,
            minImplementations: 1,
        );
    }

    // ==== منطق کاربردی تاریخ (پایه؛ تقویم جلالی در گام ۹ — Persian-First) ====

    /**
     * قالب‌بندی تاریخ با ساعت موتور Clock.
     *
     * محدودیت شناخته‌شدهٔ coupling: این متد ClockEngine را می‌پذیرد، نه یک قرارداد
     * ClockContract مستقل. معرفی قرارداد ساعت در گام‌های بعدی برنامه‌ریزی شده است.
     */
    public static function format(ClockEngine $clock, string $format): string
    {
        return $clock->now()->format($format);
    }

    /**
     * اختلاف روز میان دو تاریخ ISO (Y-m-d).
     *
     * ورودی با DateTimeImmutable::createFromFormat('Y-m-d', ...) اعتبارسنجی می‌شود؛
     * در صورت نامعتبر بودن (شامل سرریز ماه/روز) استثنای نوع‌دار پرتاب می‌شود.
     */
    public static function diffDays(string $fromIso, string $toIso): int
    {
        $from = self::parseIsoDate($fromIso);
        $to = self::parseIsoDate($toIso);

        return (int) $from->diff($to)->format('%r%a');
    }

    /**
     * امروز به‌فرمت ISO با ساعت تزریق‌شده.
     *
     * محدودیت coupling همان format: ClockEngine مستقیماً پذیرفته می‌شود.
     */
    public static function isoToday(ClockEngine $clock): string
    {
        return $clock->now()->format('Y-m-d');
    }

    /**
     * تجزیهٔ سخت‌گیرانهٔ تاریخ ISO (Y-m-d).
     * سرریز (مانند 2026-13-01) را از طریق warning_count رد می‌کند.
     */
    private static function parseIsoDate(string $iso): \DateTimeImmutable
    {
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $iso);
        $errors = \DateTimeImmutable::getLastErrors();
        $hasErrors = $dt === false
            || (is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0));
        if ($hasErrors) {
            InfrastructureException::raise(
                'تاریخ ISO نامعتبر — invalid ISO date (Y-m-d expected)',
                ['input' => $iso, 'errors' => is_array($errors) ? $errors : null],
            );
        }

        return $dt;
    }
}
