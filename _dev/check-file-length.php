<?php

declare(strict_types=1);

/**
 * CI-гард: первый файл проекта не должен быть длиннее MAX_LINES строк.
 *
 * Список legacy-файлов (baseline) — это долг, который нужно гасить:
 * разделил файл — удали путь из baseline. Новые длинные файлы запрещены.
 *
 * Запуск: php _dev/check-file-length.php [--max=300] [--list]
 */
const MAX_LINES = 300;
const BASELINE_FILE = __DIR__ . '/file-length-baseline.json';
const SKIP_DIRS = ['vendor', 'var', '.git', '.github', '_dist', 'node_modules', '.phpunit.cache'];
const SKIP_EXT = ['zip', 'phar', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'ico', 'woff', 'woff2', 'ttf', 'eot', 'pdf', 'gz', 'tar', '7z', 'mp4', 'webm', 'pyc', 'lock'];

$root = dirname(__DIR__);
chdir($root);

$max = MAX_LINES;
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--max=(\d+)$/', $arg, $m) === 1) {
        $max = (int) $m[1];
    }
}

$files = trackedFiles();
$baseline = loadBaseline();
$violations = [];
$stale = [];

foreach ($files as $file) {
    $lines = countLines($file);
    if ($lines === null) {
        continue;
    }
    if ($lines > $max) {
        if (in_array($file, $baseline, true)) {
            fwrite(STDERR, sprintf("  legacy %5d  %s\n", $lines, $file));

            continue;
        }
        $violations[$file] = $lines;
        continue;
    }
    if (in_array($file, $baseline, true)) {
        $stale[] = $file;
    }
}

fwrite(STDERR, sprintf(
    "Проверено файлов: %d, лимит: %d строк, legacy в baseline: %d\n",
    count($files),
    $max,
    count($baseline),
));

if ($stale !== []) {
    fwrite(STDERR, "\nBaseline можно сократить (файл уже в лимите):\n");
    foreach ($stale as $file) {
        fwrite(STDERR, '  - ' . $file . "\n");
    }
}

if ($violations !== []) {
    fwrite(STDERR, "\nОшибка: файлы длиннее {$max} строк и их нет в baseline:\n");
    foreach ($violations as $file => $lines) {
        fwrite(STDERR, sprintf("  %5d  %s\n", $lines, $file));
    }
    fwrite(STDERR, "\nРазделите файл или (в исключительных случаях) добавьте в _dev/file-length-baseline.json.\n");
    exit(1);
}

fwrite(STDERR, "OK: все файлы в лимите.\n");
exit(0);

/** @return list<string> */
function trackedFiles(): array
{
    $out = shell_exec('git ls-files -z');
    if (!is_string($out) || $out === '') {
        return scanFallback();
    }
    $files = array_values(array_filter(explode("\0", $out), static fn (string $f): bool => $f !== ''));

    return array_values(array_filter($files, static fn (string $f): bool => !skip($f)));
}

function skip(string $file): bool
{
    $parts = explode('/', str_replace('\\', '/', $file));
    foreach ($parts as $part) {
        if (in_array($part, SKIP_DIRS, true)) {
            return true;
        }
    }
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

    return in_array($ext, SKIP_EXT, true) || $file === 'composer.lock';
}

function countLines(string $file): ?int
{
    if (!is_file($file)) {
        return null;
    }
    $content = @file_get_contents($file);
    if ($content === false || str_contains($content, "\0")) {
        return null;
    }
    $lines = substr_count($content, "\n");
    if ($content !== '' && !str_ends_with($content, "\n")) {
        $lines++;
    }

    return $lines;
}

/** @return list<string> */
function loadBaseline(): array
{
    if (!is_file(BASELINE_FILE)) {
        return [];
    }
    $data = json_decode((string) file_get_contents(BASELINE_FILE), true);
    if (!is_array($data) || !isset($data['grandfathered']) || !is_array($data['grandfathered'])) {
        fwrite(STDERR, "Некорректный baseline: " . BASELINE_FILE . "\n");
        exit(1);
    }

    /** @var list<string> $list */
    $list = array_values(array_filter($data['grandfathered'], 'is_string'));

    return $list;
}

/** @return list<string> */
function scanFallback(): array
{
    $root = getcwd();
    $files = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            static fn (SplFileInfo $f): bool => !$f->isDir() || !in_array($f->getFilename(), SKIP_DIRS, true),
        ),
    );
    foreach ($iterator as $file) {
        if (!$file instanceof SplFileInfo || !$file->isFile()) {
            continue;
        }
        $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
        if (!skip($rel)) {
            $files[] = $rel;
        }
    }

    return $files;
}
