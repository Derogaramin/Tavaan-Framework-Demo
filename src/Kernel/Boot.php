<?php

declare(strict_types=1);

namespace Tavaan\Kernel;

use Tavaan\Contracts\EngineContract;
use Tavaan\Contracts\LifecycleContract;
use Tavaan\Exception\Engine\Boot as EngineBoot;
use Tavaan\Manifest\Check;

/**
 * ارکستراتور بوت هسته (گام ۲ — تست یکپارچه Kernel).
 *
 * ترتیب فعال‌سازی:
 * ۱. اعتبارسنجی مانیفست همهٔ موتورها (Check::validate)
 * ۲. تشخیص چرخهٔ وابستگی (MANIFEST_DEPS_CYCLE) — الزامی پیش از بوت
 * ۳. مرتب‌سازی توپولوژیک بر پایهٔ depends_on؛ تساوی‌شکنی با (layer، phase، number)
 *    — قاعدهٔ فاز: هیچ موتوری زودتر از وابستگی‌اش فعال نمی‌شود (ADR-002).
 * ۴. register → boot به ترتیب؛ هر شکست = EngineBoot (بازگشت مهارشده)
 * ۵. خاموشی به ترتیب معکوس
 */
final class Boot
{
    /** @var list<EngineContract> */
    private array $bootedOrder = [];

    private bool $isBooted = false;

    /**
     * @param array<string, EngineContract> $engines نگاشت id → موتور
     */
    public function __construct(private readonly array $engines)
    {
    }

    /** @return list<string> ترتیب فعال‌سازی حل‌شده (برای ممیزی و تست) */
    public function resolveOrder(): array
    {
        $manifests = [];
        foreach ($this->engines as $id => $engine) {
            $manifests[$id] = $engine->manifest()->toArray();
        }

        // اعتبارسنجی شما و یکتایی شناسه‌ها
        foreach ($manifests as $id => $m) {
            $errors = Check::validate($m);
            if ($errors !== []) {
                EngineBoot::raise(
                    'مانیفست موتور نامعتبر است — invalid engine manifest: ' . $id . ' (' . implode(',', $errors) . ')',
                    ['engine' => $id, 'errors' => $errors],
                );
            }
        }
        Check::assertNoCycle(array_map(
            static fn (array $m): array => $m['depends_on'],
            $manifests,
        ));

        // مرتب‌سازی توپولوژیک (Kahn) با تساوی‌شکنی (layer، phase، number)
        $remaining = $manifests;
        $order = [];
        $resolved = [];
        while ($remaining !== []) {
            $ready = [];
            foreach ($remaining as $id => $m) {
                $deps = $m['depends_on'];
                $unknown = array_diff($deps, array_keys($manifests));
                if ($unknown !== []) {
                    EngineBoot::raise(
                        'وابستگی اعلام‌نشده در پشته — unknown dependency: ' . $id . ' → ' . implode(',', $unknown),
                        ['engine' => $id, 'unknown' => array_values($unknown)],
                    );
                }
                if (array_diff($deps, $resolved) === []) {
                    $ready[] = $id;
                }
            }
            if ($ready === []) {
                EngineBoot::raise(
                    'هیچ موتور آماده‌ای باقی نماند (چرخهٔ خاموش) — no ready engine (silent cycle)',
                    ['remaining' => array_keys($remaining)],
                );
            }
            usort($ready, static function (string $a, string $b) use ($manifests): int {
                [$la, $pa, $na] = [$manifests[$a]['layer'], $manifests[$a]['phase'], $manifests[$a]['number'] ?? 0];
                [$lb, $pb, $nb] = [$manifests[$b]['layer'], $manifests[$b]['phase'], $manifests[$b]['number'] ?? 0];

                return [$la, $pa, $na] <=> [$lb, $pb, $nb];
            });
            foreach ($ready as $id) {
                $order[] = $id;
                $resolved[] = $id;
                unset($remaining[$id]);
            }
        }

        return $order;
    }

    /** بوت کامل؛ ترتیب توپولوژیک، هر موتور register سپس boot. هماهنگ‌کننده‌ها پس از بوت همهٔ موتورها. */
    public function boot(): void
    {
        $deferredCoordinators = [];
        foreach ($this->resolveOrder() as $id) {
            $engine = $this->engines[$id];
            try {
                if ($engine instanceof \Tavaan\Contracts\CoordinatorContract) {
                    // هماهنگ‌کننده‌ها پس از بوت کامل همهٔ موتورها هماهنگ می‌شوند
                    $deferredCoordinators[] = $engine;
                } else {
                    $engine->register();
                    $engine->boot();
                }
            } catch (\Throwable $e) {
                // بازگشت مهارشده: خاموشی موتورهای بوت‌شده به ترتیب معکوس
                $this->shutdown();
                EngineBoot::raise(
                    'بوت موتور شکست خورد — engine boot failed: ' . $id . ' (' . $e->getMessage() . ')',
                    ['engine' => $id],
                    $e,
                );
            }
            $this->bootedOrder[] = $engine;
        }
        // هماهنگ‌کننده‌ها پس از آماده‌شدن همهٔ موتورها (ترتیب فاز resolveOrder حفظ می‌شود)
        foreach ($deferredCoordinators as $coordinator) {
            try {
                $coordinator->coordinate();
            } catch (\Throwable $e) {
                $this->shutdown();
                EngineBoot::raise(
                    'هماهنگی شکست خورد — coordinator failed: ' . $e->getMessage(),
                    ['coordinator' => $coordinator::class],
                    $e,
                );
            }
        }
        $this->isBooted = true;
    }

    /** خاموشی به ترتیب معکوس (ایدیومپتنت؛ فقط موتورهای booted). */
    public function shutdown(): void
    {
        foreach (array_reverse($this->bootedOrder) as $engine) {
            if (!$engine instanceof EngineContract || $engine->state() !== LifecycleContract::STATE_BOOTED) {
                continue; // هماهنگ‌کننده خاموشی Engine ندارد؛ موتور بوت‌نشده هم رد می‌شود (ایدیومپوتنت)
            }
            $engine->shutdown();
        }
        $this->bootedOrder = [];
        $this->isBooted = false;
    }

    /** سلامت کل پشته: همهٔ موتورها در وضعیت booted و healthy. */
    public function isHealthy(): bool
    {
        if (!$this->isBooted) {
            return false;
        }
        foreach ($this->engines as $engine) {
            if ($engine instanceof \Tavaan\Contracts\CoordinatorContract) {
                continue; // سلامت هماهنگ‌کننده = اجرای موفق coordinate در بوت
            }
            if (!$engine->isHealthy() || $engine->state() !== 'booted') {
                return false;
            }
        }

        return true;
    }

    /** @return list<string> */
    public function bootedIds(): array
    {
        $ids = [];
        foreach ($this->bootedOrder as $engine) {
            $ids[] = $engine->manifest()->id;
        }

        return $ids;
    }
}
