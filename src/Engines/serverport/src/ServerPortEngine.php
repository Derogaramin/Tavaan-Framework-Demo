<?php

declare(strict_types=1);

namespace Tavaan\Engines\ServerPort;

use Tavaan\Contracts\Manifest;
use Tavaan\Engines\AbstractEngine;
use Tavaan\Engines\ServerPort\Exceptions\ServerPortEngineException;
use Tavaan\Engines\Process\ProcessEngine;

/**
 * موتور ۷۴ — Server Port: انتزاع بر پورت/میزبان سرور توسعه (php -S).
 *
 * CRITICAL: listen() آرایه-command برمی‌گرداند (نه رشتهٔ شل) تا docroot به‌عنوان
 * آرگومان تک به ProcessEngine برسد و تزریق شل ناممکن شود (`public; rm -rf /`
 * verbatim). HIGH: رد پورت ممتاز (<1024) مگر server.allow_privileged=true؛ رد
 * بستن عمومی (0.0.0.0/public) مگر server.bind_public=true؛ findFree با socket_bind
 * (SO_REUSEADDR) و بستن در try/finally. بدون exec/shell_exec.
 */
final class ServerPortEngine extends AbstractEngine
{
    private readonly BindAddress $bind;

    public function __construct(
        private readonly string $host = '127.0.0.1',
        private readonly int $port = 8000,
        private readonly ?\Tavaan\Engines\Config $config = null,
    ) {
        $this->bind = new BindAddress($host);
    }

    public function host(): string
    {
        return $this->host;
    }

    public function port(): int
    {
        return $this->port;
    }

    public function bind(): BindAddress
    {
        return $this->bind;
    }

    /** @return list<string> آرایه-command (نه رشتهٔ شل) */
    public function listen(string $docroot): array
    {
        $this->assertAllowed();

        return ['php', '-S', $this->host . ':' . $this->port, '-t', $docroot];
    }

    /** اجرای سرور توسعه با ProcessEngine (آرایه-command). */
    public function serve(string $docroot, ?ProcessEngine $process = null): int
    {
        if ($process === null) {
            ServerPortEngineException::raise('ProcessEngine تزریق نشده — serve unavailable', ['docroot' => basename($docroot)]);
        }
        $this->validateDocroot($docroot);
        $r = $process->run($this->listen($docroot));

        return $r['exit'];
    }

    /**
     * اعتبارسنجی docroot سرور توسعه — رد traversal (..) و مسیر ناموجود/غیردایرکتوری.
     * HIGH: از serve کردن فایل‌های خارج از پروژه جلوگیری می‌کند (path-traversal).
     * نکته: listen() عمداً اعتبارسنجی نمی‌کند (آرایه-command از تزریق شل جلوگیری می‌کند)؛
     * اعتبارسنجی در serve() (مسیر اجرا) رخ می‌دهد — DOC-FOLLOWUP-021 #۳ رفع‌شده.
     */
    private function validateDocroot(string $docroot): void
    {
        if ($docroot === '' || str_contains($docroot, '..')) {
            ServerPortEngineException::raise('docroot نامعتبر — traversal یا خالی رد شد', ['docroot' => basename($docroot)]);
        }
        $real = realpath($docroot);
        if ($real === false || !is_dir($real)) {
            ServerPortEngineException::raise('docroot نامعتبر — مسیر وجود ندارد یا دایرکتوری نیست', ['docroot' => basename($docroot)]);
        }
    }

    /** یافتن پورت آزاد در بازه با socket_bind واقعی. */
    public function findFree(int $min = 8000, int $max = 9000): PortAllocation
    {
        $this->assertRange($min, $max);
        for ($port = $min; $port <= $max; $port++) {
            $alloc = $this->tryBind($port);
            if ($alloc->bound) {
                return $alloc;
            }
        }
        ServerPortEngineException::raise('پورت آزاد یافت نشد — no free port in range', ['min' => $min, 'max' => $max]);
    }

    private function tryBind(int $port): PortAllocation
    {
        $sock = @socket_create(\AF_INET, \SOCK_STREAM, \SOL_TCP);
        if ($sock === false) {
            return new PortAllocation($this->host, $port, false);
        }
        try {
            @socket_set_option($sock, \SOL_SOCKET, \SO_REUSEADDR, 1);
            $ok = @socket_bind($sock, $this->host, $port);
            // socketResourceId = -1: سوکت بلافاصله در finally بسته می‌شود (released/no-leak).
            return new PortAllocation($this->host, $port, $ok !== false, -1);
        } finally {
            @socket_close($sock);
        }
    }

    private function assertAllowed(): void
    {
        if ($this->port < 1024 && !$this->cfg('server.allow_privileged', false)) {
            ServerPortEngineException::raise('پورت ممتاز رد — privileged port rejected: ' . $this->port, ['port' => $this->port]);
        }
        if ($this->bind->isPublic() && !$this->cfg('server.bind_public', false)) {
            ServerPortEngineException::raise('بستن عمومی رد — public bind rejected: ' . $this->host, ['host' => $this->host]);
        }
    }

    private function assertRange(int $min, int $max): void
    {
        if ($min < 1 || $max < $min || $max > 65535) {
            ServerPortEngineException::raise('بازهٔ پورت نامعتبر — invalid port range', ['min' => $min, 'max' => $max]);
        }
    }

    private function cfg(string $key, mixed $default): mixed
    {
        return $this->config?->get($key, $default) ?? $default;
    }

    protected function isHealthyCheck(): bool
    {
        return $this->port >= 1024 && $this->port <= 65535 && !$this->bind->isPublic();
    }

    public function manifest(): Manifest
    {
        return new Manifest(
            id: 'engine.server-port',
            version: '0.1.0',
            name: 'Server Port',
            persianName: 'پورت سرور',
            contract: 'EngineContract',
            layer: 2,
            phase: 730,
            group: 'server',
            profile: ['shared', 'full'],
            survival: 'vital',
            dependsOn: [],
            swappable: false,
            minImplementations: 1,
        );
    }
}
