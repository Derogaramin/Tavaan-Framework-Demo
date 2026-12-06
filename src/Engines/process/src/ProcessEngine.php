<?php

declare(strict_types=1);

namespace Tavaan\Engines\Process;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Exception\Infrastructure\Process;

/**
 * موتور ۹ — Process: اجرای فرایند (phase 80، io).
 *
 * اجرای فرمان به‌صورت آرایه (بدون shell) با مهلت زمانی. مهارها: ماتریing
 * فرمان در پیام/زمینهٔ استثنا (فقط basename + شمارش آرگومان — نه رشتهٔ کامل،
 * تا اسرار نشت نکند)، پاکسازی منابع در try/finally، و تخلیهٔ لوله‌ها پیش از
 * proc_terminate در مهلت. وابستگی: بدون (engine.stream حذف شد — استفاده نمی‌کرد).
 */
final class ProcessEngine extends AbstractEngine
{
    /** @param list<string> $command */
    public function run(array $command, ?string $cwd = null, int $timeoutSeconds = 30): array
    {
        $this->validateCommand($command);
        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $process = proc_open($command, $descriptors, $pipes, $cwd);
        if (!is_resource($process)) {
            Process::raise('شکست آغاز فرایند — process start failure: ' . $this->redactCommand($command), $this->redactContext($command));
        }
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        fclose($pipes[0]);
        try {
            return $this->pump($process, $pipes, $command, $timeoutSeconds);
        } finally {
            if (isset($pipes[1]) && is_resource($pipes[1])) {
                fclose($pipes[1]);
            }
            if (isset($pipes[2]) && is_resource($pipes[2])) {
                fclose($pipes[2]);
            }
            if (is_resource($process)) {
                proc_close($process);
            }
        }
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.process',
            version: '0.1.0',
            name: 'Process',
            persianName: 'فرایند',
            contract: 'EngineContract',
            layer: 2,
            phase: 80,
            group: 'io',
            dependsOn: [],
        );
    }

    /** @param list<string> $command */
    private function validateCommand(array $command): void
    {
        if (!isset($command[0]) || !is_string($command[0]) || $command[0] === '') {
            Process::raise('فرمان خالی — empty command', ['bin' => '', 'argc' => 0]);
        }
    }

    /** @param list<string> $command */
    private function redactCommand(array $command): string
    {
        return basename($command[0]) . ' (' . max(0, count($command) - 1) . ' args)';
    }

    /** @param list<string> $command @return array<string, mixed> */
    private function redactContext(array $command): array
    {
        return ['bin' => basename($command[0]), 'argc' => max(0, count($command) - 1)];
    }

    /** @param array{0:resource,1:resource,2:resource} $pipes */
    private function pump($process, array $pipes, array $command, int $timeoutSeconds): array
    {
        $stdout = '';
        $stderr = '';
        $start = time();
        $status = ['running' => false, 'exitcode' => -1];
        while (($status = proc_get_status($process))['running'] ?? false) {
            $stdout .= (string) stream_get_contents($pipes[1]);
            $stderr .= (string) stream_get_contents($pipes[2]);
            if (time() - $start > $timeoutSeconds) {
                $this->drain($pipes);
                proc_terminate($process);
                Process::raise('فرایند از مهلت گذشت — process timeout: ' . $this->redactCommand($command), $this->redactContext($command));
            }
            usleep(10_000);
        }
        $stdout .= (string) stream_get_contents($pipes[1]);
        $stderr .= (string) stream_get_contents($pipes[2]);

        return ['exit' => $status['exitcode'] ?? -1, 'stdout' => $stdout, 'stderr' => $stderr];
    }

    /** @param array{0:resource,1:resource,2:resource} $pipes */
    private function drain(array $pipes): void
    {
        for ($i = 0; $i < 50; $i++) {
            $before = '';
            $before .= (string) stream_get_contents($pipes[1]);
            $before .= (string) stream_get_contents($pipes[2]);
            if ($before === '') {
                break;
            }
            usleep(5_000);
        }
    }
}
