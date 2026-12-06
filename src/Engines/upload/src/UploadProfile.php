<?php

declare(strict_types=1);

namespace Tavaan\Engines\Upload;

/**
 * نمایهٔ امنیتی بارگذاری — تغییرناپذیر.
 *
 * پسوندهای مجاز، نگاشت پسوند → MIME مورد انتظار، سقف حجم و فهرست سیاه
 * پسوندهای اجرایی/خطرناک را در بر می‌گیرد.
 *
 * @param list<string> $allowedExts
 * @param array<string, string> $mimeMap
 * @param list<string> $denyList
 */
final readonly class UploadProfile
{
    public function __construct(
        public array $allowedExts = ['png', 'jpg', 'jpeg', 'gif', 'pdf', 'txt', 'zip'],
        public array $mimeMap = [
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'pdf' => 'application/pdf',
            'txt' => 'text/plain',
            'zip' => 'application/zip',
        ],
        public int $maxBytes = 5_000_000,
        public array $denyList = ['php', 'php5', 'php7', 'php8', 'phar', 'phtml', 'phtm', 'phps', 'shtml', 'htaccess', 'htpasswd', 'user.ini', 'exe', 'sh', 'bat', 'com', 'cmd', 'vbs', 'cgi', 'pl', 'py', 'asp', 'aspx', 'jsp', 'war', 'js', 'svg', 'html', 'htm'],
    ) {
    }

    public static function default(): self
    {
        return new self();
    }
}
