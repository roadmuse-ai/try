<?php
declare(strict_types=1);

http_response_code(404);

require dirname(__DIR__) . '/app/bootstrap.php';

$page = [
    'title' => 'Page not found · RoadMuse',
    'description' => 'That page is not on the RoadMuse website.',
    'current' => 'missing',
];

require APP_PATH . '/header.php';
?>
<main id="content">
    <header class="page-intro">
        <div class="shell">
            <p class="kicker">Mile marker missing</p>
            <h1>That page is not on this road.</h1>
            <p class="lede">The address does not match a page on the RoadMuse site.</p>
            <div class="actions">
                <a class="button" href="<?php echo e(url('/')); ?>">Back to the start</a>
                <a class="button button--ghost" href="<?php echo e(url('/contact.php')); ?>">Write to us</a>
            </div>
        </div>
    </header>
</main>
<?php require APP_PATH . '/footer.php'; ?>
