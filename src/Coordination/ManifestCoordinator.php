<?php

declare(strict_types=1);

namespace Tavaan\Coordination;

use Tavaan\Contracts\CoordinatorContract;
use Tavaan\Contracts\EngineContract;
use Tavaan\Contracts\Manifest;
use Tavaan\Manifest\Check;

/**
 * هماهنگ‌کنندهٔ ۴۹ — مانیفست: اعتبارسنجی کامل همهٔ مانیفست‌ها + تشخیص چرخه.
 *
 * در بوت، مانیفست هر موتور را با Check::validate می‌سنجد و چرخهٔ وابستگی را رد می‌کنیم.
 * phase 940، layer 3، group orchestration، profile shared+full، survival vital. (DoD #۳)
 */
final class ManifestCoordinator implements CoordinatorContract
{
    /** @param array<string, mixed> $engines */
    public function __construct(private readonly array $engines)
    {
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'coordinator.manifest',
            version: '0.1.0',
            name: 'Manifest Coordinator',
            persianName: 'هماهنگ‌کنندهٔ مانیفست',
            contract: 'CoordinatorContract',
            layer: 3,
            phase: 940,
            group: 'orchestration',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }

    public function coordinate(): void
    {
        $graph = [];
        foreach ($this->engines as $id => $e) {
            if (!($e instanceof EngineContract)) {
                continue;
            }
            $arr = $e->manifest()->toArray();
            $arr['id'] = $id;
            $errors = Check::validate($arr);
            if ($errors !== []) {
                \Tavaan\Exception\CoordinatorException::raise(
                    'مانیفست نامعتبر — invalid manifest: ' . $id . ' (' . implode(',', $errors) . ')',
                    ['engine' => $id, 'errors' => $errors],
                );
            }
            $graph[$id] = $arr['depends_on'];
        }
        Check::assertNoCycle($graph);
    }
}
