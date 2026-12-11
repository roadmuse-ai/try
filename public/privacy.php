<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$page = [
    'title' => 'Privacy · RoadMuse',
    'description' => 'What the RoadMuse public website collects. This page covers the company site, not the route-planning app.',
    'current' => 'privacy',
];

require APP_PATH . '/header.php';
?>
<main id="content">
    <header class="page-intro">
        <div class="shell">
            <p class="kicker">Privacy</p>
            <h1>This page covers the website, not the app.</h1>
            <p class="lede">roadmuse.io is the public introduction. The route planner at roadmuse.ai is a separate product, with its own handling of trips, places, and location.</p>
        </div>
    </header>
    <section class="section">
        <div class="shell prose">
            <h2>What this site collects</h2>
            <p>If you send the contact form, we keep the name, email, organization, topic, and message you typed, along with the time it arrived. We keep them so a person can read the note and reply. We do not sell that information, and we do not use it to advertise.</p>
            <p>The note is stored on the server that hosts this website. It stays until someone who runs the site deletes it. To ask for a deletion, send another note from the same email address and say which message should be removed.</p>
            <h2>What this site does not do</h2>
            <p>Pages here do not run an analytics tracker. Type is set with fonts already on your computer, so the site does not ask a font service who you are.</p>
            <p>The contact form asks you to leave one field empty. That field is a trap for automated senders. If it is filled in, the note is discarded and looks, on the page, as if it was received.</p>
            <h2>Leaving this site</h2>
            <p>Links labeled as the app go to <a href="<?php echo e(APP_URL); ?>" rel="noopener">roadmuse.ai</a>. From there, you are in the product, and this page no longer describes what happens.</p>
        </div>
    </section>
</main>
<?php require APP_PATH . '/footer.php'; ?>
