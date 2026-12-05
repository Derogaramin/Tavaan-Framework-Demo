<?php

declare(strict_types=1);

namespace Tavaan\Engines\Process;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;

/**
 * موتور ۹ — Process: اجرای فرایند (phase 80، io).
 *
 * اجرای فرمان به‌صورت آرایه (بدون shell) با مهلت زمانی؛ خروجی/ورودی مهارشده.
 * وابستگی: engine.stream.
 */
final class ProcessEngine extends AbstractEngine
{
    /** @return array{exit:int, stdout:string, stderr:string} */
    public function run(array $command, ?string $cwd = null, int $timeoutSeconds = 30): array
    {
        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $process = proc_open($command, $descriptors, $pipes, $cwd);
        if (!is_resource($process)) {
            \Tavaan\Exception\Infrastructure\Process::raise('شکست آغاز فرایند — process start failure: ' . implode(' ', $command), ['command' => $command]);
        }
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        fclose($pipes[0]);

        $stdout = '';
        $stderr = '';
        $start = time();
        while (($status = proc_get_status($process))['running'] ?? false) {
            $chunk = (string) stream_get_contents($pipes[1]);
            $stdout .= $chunk;
            $errChunk = (string) stream_get_contents($pipes[2]);
            $stderr .= $errChunk;
            if (time() - $start > $timeoutSeconds) {
                proc_terminate($process);
                proc_close($process);
                fclose($pipes[1]);
                fclose($pipes[2]);
                \Tavaan\Exception\Infrastructure\Process::raise('فرایند از مهلت گذشت — process timeout: ' . implode(' ', $command), ['command' => $command]);
            }
            usleep(10_000);
        }
        $stdout .= (string) stream_get_contents($pipes[1]);
        $stderr .= (string) stream_get_contents($pipes[2]);
        $exit = $status['exitcode'] ?? -1;
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);

        return ['exit' => $exit, 'stdout' => $stdout, 'stderr' => $stderr];
    }

    public function manifest(): Manifest
    {
        return new Manifest(id: 'engine.process', version: '0.1.0', name: 'Process', persianName: 'فرایند', layer: 2, phase: 80, group: 'io', dependsOn: ['engine.stream']);
    }
}
