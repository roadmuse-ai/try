<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$files = [];
foreach (['app', 'public', 'scripts', 'tests'] as $directory) {
    if (!is_dir($root . '/' . $directory)) {
        continue;
    }
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $directory, FilesystemIterator::SKIP_DOTS)) as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
}
$files = array_merge($files, [$root . '/lambda.php', $root . '/router.php']);
foreach ($files as $file) {
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $output, $status);
    if ($status !== 0) {
        fwrite(STDERR, implode("\n", $output) . "\n");
        exit(1);
    }
    $output = [];
}
echo 'PHP syntax checked: ' . count($files) . " files.\n";
