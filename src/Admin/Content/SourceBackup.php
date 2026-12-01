<?php

declare(strict_types=1);

namespace Damoony\Admin\Content;

use Damoony\Core\Files\Paths;

/**
 * Бэкап исходника перед перезаписью из админки.
 */
final class SourceBackup
{
    public function __construct(private readonly Paths $paths)
    {
    }

    public function copy(string $source, string $name): void
    {
        $backupDir = $this->paths->root() . '/var/backups/content';
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0o775, true);
        }
        copy($source, $backupDir . '/' . $name . '-' . date('Ymd-His') . '.bak');
    }
}
