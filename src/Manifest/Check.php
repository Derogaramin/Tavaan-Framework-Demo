<?php

declare(strict_types=1);

namespace Tavaan\Manifest;

use Tavaan\Exception\Manifest\Schema as ManifestSchema;

/**
 * اعتبارسنج شمای مانیفست — مطابق جدول «اعتبارسنجی شمای مانیفست» سند رسمی.
 *
 * مرجع: tavaan/02-موتورها/01-هسته/001-errorhandler/17-machine-readable.md
 * هر نقض با کد خطای مشخص گزارش می‌شود و دروازهٔ CI را متوقف می‌کند.
 */
final class Check
{
    public const MANIFEST_ID_INVALID          = 'MANIFEST_ID_INVALID';
    public const MANIFEST_CONTRACT_INVALID    = 'MANIFEST_CONTRACT_INVALID';
    public const MANIFEST_PROFILE_INVALID     = 'MANIFEST_PROFILE_INVALID';
    public const MANIFEST_SURVIVAL_INVALID    = 'MANIFEST_SURVIVAL_INVALID';
    public const MANIFEST_DEPS_INVALID        = 'MANIFEST_DEPS_INVALID';
    public const MANIFEST_DEPS_CYCLE          = 'MANIFEST_DEPS_CYCLE';
    public const MANIFEST_SWAPPABLE_INVALID   = 'MANIFEST_SWAPPABLE_INVALID';
    public const MANIFEST_MIN_IMPL_INVALID    = 'MANIFEST_MIN_IMPL_INVALID';
    public const MANIFEST_LAYER_INVALID       = 'MANIFEST_LAYER_INVALID';

    private const VALID_PROFILES = ['shared', 'full'];
    private const VALID_SURVIVAL = ['vital', 'non-vital'];

    /**
     * اعتبارسنجی کامل مانیفست؛ فهرست کدهای خطا را برمی‌گرداند (خالی = معتبر).
     *
     * @param array<string, mixed> $manifest
     * @return list<string>
     */
    public static function validate(array $manifest): array
    {
        $errors = [];

        // id: غیرخالی (یکتایی در سطح Registry سنجیده می‌شود)
        $id = $manifest['id'] ?? '';
        if (!is_string($id) || $id === '') {
            $errors[] = self::MANIFEST_ID_INVALID;
        }

        // contract: رشتهٔ غیرخالی
        $contract = $manifest['contract'] ?? null;
        if (!is_string($contract) || $contract === '') {
            $errors[] = self::MANIFEST_CONTRACT_INVALID;
        }

        // profile: آرایهٔ غیرخالی، زیرمجموعهٔ [shared, full]
        $profile = $manifest['profile'] ?? null;
        if (!is_array($profile) || $profile === []
            || array_diff(array_values($profile), self::VALID_PROFILES) !== []) {
            $errors[] = self::MANIFEST_PROFILE_INVALID;
        }

        // survival: عضو [vital, non-vital]
        $survival = $manifest['survival'] ?? null;
        if (!is_string($survival) || !in_array($survival, self::VALID_SURVIVAL, true)) {
            $errors[] = self::MANIFEST_SURVIVAL_INVALID;
        }

        // depends_on: آرایه‌ای از شناسه‌های رشته‌ای غیرخالی
        $deps = $manifest['depends_on'] ?? [];
        if (!is_array($deps)) {
            $errors[] = self::MANIFEST_DEPS_INVALID;
        } else {
            foreach ($deps as $dep) {
                if (!is_string($dep) || $dep === '') {
                    $errors[] = self::MANIFEST_DEPS_INVALID;
                    break;
                }
            }
        }

        // swappable: بولی
        if (array_key_exists('swappable', $manifest) && !is_bool($manifest['swappable'])) {
            $errors[] = self::MANIFEST_SWAPPABLE_INVALID;
        }

        // min_implementations: صحیح ≥ ۱
        $minImpl = $manifest['min_implementations'] ?? 1;
        if (!is_int($minImpl) || $minImpl < 1) {
            $errors[] = self::MANIFEST_MIN_IMPL_INVALID;
        }

        // layer: صحیح ≥ ۰
        $layer = $manifest['layer'] ?? 0;
        if (!is_int($layer) || $layer < 0) {
            $errors[] = self::MANIFEST_LAYER_INVALID;
        }

        return array_values(array_unique($errors));
    }

    /**
     * مانیفست باید معتبر باشد؛ نقض شما = استثنای برگهٔ Manifest\Schema.
     *
     * @param array<string, mixed> $manifest
     * @throws ManifestSchema وقتی مانیفست نقض شما است
     */
    public static function assertValid(array $manifest): void
    {
        $errors = self::validate($manifest);
        if ($errors !== []) {
            ManifestSchema::raise(
                sprintf(
                    'مانیفست نامعتبر است — کدهای خطا: %s (invalid manifest, error codes: %s)',
                    implode(', ', $errors),
                    implode(', ', $errors),
                ),
                ['errors' => $errors, 'id' => (string) ($manifest['id'] ?? '?')],
            );
        }
    }

    /**
     * تشخیص چرخهٔ وابستگی در گراف مانیفست‌ها (الزامی پیش از بوت — MANIFEST_DEPS_CYCLE).
     *
     * @param array<string, list<string>> $graph نگاشت id → depends_on
     * @return list<string> چرخه‌های یافت‌شده (خالی = بدون چرخه)
     */
    public static function findCycles(array $graph): array
    {
        $cycles = [];
        $seen = [];

        foreach (array_keys($graph) as $start) {
            if (isset($seen[$start])) {
                continue;
            }
            $path = [];
            $onPath = [];
            $node = $start;

            while (is_string($node) && !isset($onPath[$node])) {
                $onPath[$node] = true;
                $path[] = $node;
                $deps = $graph[$node] ?? [];
                $node = $deps[0] ?? null; // طی اولین وابستگی برای یافتن مسیر چرخه
                if ($node === null) {
                    break;
                }
            }

            if (is_string($node) && isset($onPath[$node])) {
                $pos = array_search($node, $path, true);
                if ($pos !== false) {
                    $cycles[] = implode(' → ', array_slice($path, (int) $pos)) . ' → ' . $node;
                }
            }

            foreach ($onPath as $n => $_) {
                $seen[$n] = true;
            }
        }

        return $cycles;
    }

    /**
     * گراف نباید چرخه داشته باشد؛ در غیر این صورت استثنا پرتاب می‌شود.
     *
     * @param array<string, list<string>> $graph
     * @throws \Tavaan\Exception\Manifest\Conflict وقتی چرخهٔ وابستگی وجود دارد
     */
    public static function assertNoCycle(array $graph): void
    {
        $cycles = self::findCycles($graph);
        if ($cycles !== []) {
            \Tavaan\Exception\Manifest\Conflict::raise(
                'چرخهٔ وابستگی مانیفست — MANIFEST_DEPS_CYCLE: ' . implode(' | ', $cycles),
                ['cycles' => $cycles],
            );
        }
    }
}
