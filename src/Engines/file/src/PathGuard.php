<?php

declare(strict_types=1);

namespace Tavaan\Engines\File;

use Tavaan\Exception\Infrastructure\PathTraversal;

/**
 * نگهبان حل مسیر امن — مسیرهای نسبی را درون ریشهٔ مجاز نگه می‌دارد و
 * سیم‌لینک‌های فرار از ریشه را با realpath رد می‌کند.
 *
 * تغییرناپذیر (readonly) تا بتوان آن را بدون ریسک میان موتورهای هم‌خانواده
 * (Stream/Archive/Upload) به‌اشتراک گذاشت.
 */
final readonly class PathGuard
{
    public function __construct(
        private string $root,
        private bool $allowSymlinks = false,
    ) {
    }

    public function root(): string
    {
        return $this->root;
    }

    public function isWithinRoot(string $real): bool
    {
        return $real === $this->root || str_starts_with($real, $this->root . '/');
    }

    /** حل مسیر امن؛ خروج از ریشه یا سیم‌لینکِ فرار = PathTraversal. */
    public function safePath(string $relative): string
    {
        $segments = $this->normalizeSegments($relative);
        $candidate = $this->root . '/' . implode('/', $segments);

        return $this->canonicalizeWithinRoot($candidate, $relative);
    }

    /** @return list<string> */
    private function normalizeSegments(string $relative): array
    {
        if ($relative === '' || $relative === '.') {
            return [];
        }
        if (str_starts_with($relative, '/') || str_starts_with($relative, '\\')) {
            PathTraversal::raise('مسیر مطلق مجاز نیست — absolute path rejected: ' . $relative, ['relative' => $relative]);
        }
        $parts = [];
        foreach (explode('/', str_replace('\\', '/', $relative)) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                if ($parts === []) {
                    PathTraversal::raise('خروج از ریشهٔ مجاز — path traversal: ' . $relative, ['relative' => $relative]);
                }
                array_pop($parts);
                continue;
            }
            $parts[] = $segment;
        }

        return $parts;
    }

    private function canonicalizeWithinRoot(string $candidate, string $relative): string
    {
        $ancestor = $candidate;
        while ($ancestor !== $this->root && !file_exists($ancestor)) {
            $ancestor = dirname($ancestor);
        }
        $realAncestor = realpath($ancestor);
        if ($realAncestor === false || !$this->isWithinRoot($realAncestor)) {
            PathTraversal::raise('خروج از ریشه/سیم‌لینک فرار — path/symlink escape: ' . $relative, ['relative' => $relative]);
        }
        if (!$this->allowSymlinks && is_link($ancestor)) {
            PathTraversal::raise('سیم‌لینک مجاز نیست — symlink not allowed: ' . $relative, ['relative' => $relative]);
        }
        $tail = substr($candidate, strlen($ancestor));
        $resolved = ($tail === false || $tail === '') ? $realAncestor : $realAncestor . $tail;
        if (file_exists($resolved)) {
            $real = realpath($resolved);
            if ($real === false || !$this->isWithinRoot($real)) {
                PathTraversal::raise('سیم‌لینک فرار — symlink escape: ' . $relative, ['relative' => $relative]);
            }
            if (!$this->allowSymlinks && is_link($resolved)) {
                PathTraversal::raise('سیم‌لینک مجاز نیست — symlink not allowed: ' . $relative, ['relative' => $relative]);
            }

            return $real;
        }

        return $resolved;
    }
}
