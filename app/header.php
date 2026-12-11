<?php
declare(strict_types=1);

$page = array_merge([
    'title' => SITE_NAME . ' — ' . SITE_TAGLINE,
    'description' => 'RoadMuse turns a plain-language trip into a route you can review, then hands it to the navigator you already use.',
    'current' => 'home',
], $page ?? []);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?php echo e($page['description']); ?>">
    <meta name="theme-color" content="#fffaf0">
    <meta property="og:title" content="<?php echo e($page['title']); ?>">
    <meta property="og:description" content="<?php echo e($page['description']); ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo e(PUBLIC_SITE_URL . ($_SERVER['REQUEST_URI'] ?? '/')); ?>">
    <title><?php echo e($page['title']); ?></title>
    <link rel="icon" href="<?php echo e(asset('favicon.svg')); ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?php echo e(asset('css/site.css')); ?>">
</head>
<body class="page-<?php echo e($page['current']); ?>">
<a class="skip" href="#content">Skip to content</a>
<header class="site-header">
    <div class="shell header-bar">
        <a class="brand" href="<?php echo e(url('/')); ?>">
            <?php echo wordmark(); ?>
            <span class="brand__meta">Route planning</span>
        </a>
        <button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="site-nav">Menu</button>
        <nav class="nav" id="site-nav" data-nav aria-label="Primary">
            <?php foreach (nav_items() as $key => [$label, $href]) : ?>
                <a href="<?php echo e($href); ?>"<?php echo $page['current'] === $key ? ' aria-current="page"' : ''; ?>><?php echo e($label); ?></a>
            <?php endforeach; ?>
            <a class="button button--small" href="<?php echo e(APP_URL); ?>" rel="noopener">Open the app <span aria-hidden="true">→</span></a>
        </nav>
    </div>
</header>
