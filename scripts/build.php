<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$build = $root . '/build';
if (!is_file($root . '/vendor/autoload.php')) {
    throw new RuntimeException('Run composer install before building.');
}
function remove_tree(string $directory): void
{
    if (!is_dir($directory)) {
        return;
    }
    foreach (new FilesystemIterator($directory) as $item) {
        $item->isDir() ? remove_tree($item->getPathname()) : unlink($item->getPathname());
    }
    rmdir($directory);
}
function copy_tree(string $source, string $destination): void
{
    if (!is_dir($destination)) {
        mkdir($destination, 0755, true);
    }
    foreach (new FilesystemIterator($source) as $item) {
        $target = $destination . '/' . $item->getFilename();
        $item->isDir() ? copy_tree($item->getPathname(), $target) : copy($item->getPathname(), $target);
    }
}
remove_tree($build);
mkdir($build . '/lambda/public', 0755, true);
mkdir($build . '/assets', 0755, true);
copy_tree($root . '/app', $build . '/lambda/app');
copy_tree($root . '/vendor', $build . '/lambda/vendor');
copy($root . '/lambda.php', $build . '/lambda/lambda.php');
foreach (glob($root . '/public/*.php') as $file) {
    copy($file, $build . '/lambda/public/' . basename($file));
}
$manifest = [];
$assets = $root . '/public/assets/';
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($assets, FilesystemIterator::SKIP_DOTS)) as $file) {
    if (!$file->isFile()) {
        continue;
    }
    $relative = substr($file->getPathname(), strlen($assets));
    $extension = pathinfo($relative, PATHINFO_EXTENSION);
    $hashed = substr($relative, 0, -(strlen($extension) + 1)) . '.' . substr(hash_file('sha256', $file->getPathname()), 0, 16) . '.' . $extension;
    $destination = $build . '/assets/assets/' . $hashed;
    if (!is_dir(dirname($destination))) {
        mkdir(dirname($destination), 0755, true);
    }
    copy($file->getPathname(), $destination);
    $manifest[$relative] = $hashed;
}
file_put_contents($build . '/lambda/asset-manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
echo 'Built PHP Lambda package and ' . count($manifest) . " fingerprinted assets.\n";
