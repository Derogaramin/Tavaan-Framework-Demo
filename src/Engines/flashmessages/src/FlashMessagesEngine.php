<?php

declare(strict_types=1);

namespace Tavaan\Engines\FlashMessages;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\Session\SessionEngine;

/**
 * موتور ۱۰۴ — Flash Messages: پیام‌های گذرای session-backed (phase 570، presentation).
 *
 * CRITICAL: بار پیام‌ها در Session نگه‌داری می‌شود (نه حافظهٔ درون‌پروسه‌ای) تا
 * در درخواست دوم (پس از بازهدایت) زنده بماند. شکل بار نشست:
 *   _flash      => ['error' => [...], 'success' => [...]]   پیام‌های یک‌بارمصرف
 *   _flash_keep => ['error']                                 نوع‌های نگه‌داری‌شده
 * take() پیام‌ها را برمی‌گرداند و سپس _flash را پاک می‌کند؛ نوع‌های _flash_keep
 * به‌عنوان flash عادی برای درخواست بعد بازنویسی می‌شوند (demote).
 * وابستگی: engine.session (real DI؛ view در ۷b با take() می‌خواند).
 */
final class FlashMessagesEngine extends AbstractEngine
{
    private const KEY_FLASH = '_flash';
    private const KEY_KEEP = '_flash_keep';

    public function __construct(private readonly SessionEngine $session)
    {
    }

    /** افزودن پیام گذرا به نوع (پایدارسازی در Session). */
    public function flash(string $type, string $message): void
    {
        $messages = $this->load();
        $messages[$type][] = $message;
        $this->persist($messages);
    }

    /** بردن همهٔ پیام‌ها (یک‌بارمصرف): بازگشت + پاک‌سازی + demote نگه‌داری‌شده‌ها. */
    public function take(): array
    {
        $messages = $this->load();
        $keep = $this->keepTypes();
        $this->session->remove(self::KEY_FLASH);
        // demote: نوع‌های نگه‌داری‌شده به‌عنوان flash عادی برای درخواست بعد بازنویسی.
        $demoted = [];
        foreach ($keep as $type) {
            if (isset($messages[$type])) {
                $demoted[$type] = $messages[$type];
            }
        }
        if ($demoted !== []) {
            $this->persist($demoted);
        }
        $this->session->remove(self::KEY_KEEP);

        return $messages;
    }

    /** بردن یک نوع فقط (یک‌بارمصرف برای آن نوع). @return list<string> */
    public function takeType(string $type): array
    {
        $messages = $this->load();
        $taken = $messages[$type] ?? [];
        unset($messages[$type]);
        $this->persist($messages);

        return $taken;
    }

    public function has(string $type): bool
    {
        return isset($this->load()[$type]);
    }

    /** نگاه غیرمخرب به یک نوع. @return list<string> */
    public function get(string $type): array
    {
        return $this->load()[$type] ?? [];
    }

    /** نگه‌داری نوع‌ها برای درخواست بعد (take پاک نمی‌کند). @param string|list<string> $types */
    public function keep(string|array $types): void
    {
        $list = is_array($types) ? $types : [$types];
        $keep = $this->keepTypes();
        foreach ($list as $type) {
            $keep[] = (string) $type;
        }
        $this->session->set(self::KEY_KEEP, array_values(array_unique($keep)));
    }

    public function count(): int
    {
        return array_sum(array_map('count', $this->load()));
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.flash-messages',
            version: '0.1.0',
            name: 'Flash Messages',
            persianName: 'پیام‌های گذرا',
            layer: 2,
            phase: 570,
            group: 'presentation',
            dependsOn: ['engine.session'],
        );
    }

    // --- بارگذاری/پایدارسازی در Session (private) ---

    /** @return array<string, list<string>> */
    private function load(): array
    {
        $messages = $this->session->get(self::KEY_FLASH);
        return is_array($messages) ? $messages : [];
    }

    /** @param array<string, list<string>> $messages */
    private function persist(array $messages): void
    {
        $this->session->set(self::KEY_FLASH, $messages);
    }

    /** @return list<string> */
    private function keepTypes(): array
    {
        $keep = $this->session->get(self::KEY_KEEP);
        return is_array($keep) ? array_values(array_map('strval', $keep)) : [];
    }
}
