<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$page = [
    'title' => 'About · RoadMuse',
    'description' => 'The public introduction to RoadMuse: what the product is, how to describe it, and how to reach the people who run it.',
    'current' => 'about',
];

require APP_PATH . '/header.php';
?>
<main id="content">
    <header class="page-intro">
        <div class="shell">
            <p class="kicker">About</p>
            <h1>A public face for a planning product.</h1>
            <p class="lede">RoadMuse plans the route. This website is how the company shows up: what the product is for, what it will not pretend to be, and where a person can write.</p>
        </div>
    </header>

    <section class="section" aria-labelledby="facts-title">
        <div class="shell split">
            <div class="prose">
                <h2 id="facts-title">What RoadMuse is</h2>
                <p>You already know the kind of drive you want. The product’s job is to take that description seriously — build a route from it, let you question the result, and pass it to a navigator without making you retype the day.</p>
                <p>The app itself runs at <a href="<?php echo e(APP_URL); ?>" rel="noopener">roadmuse.ai</a>. Use this site when you are writing about RoadMuse, comparing it, or asking to work with it. Use the app when you are planning a trip.</p>
                <p>The wordmark is Road and Muse, set as one name: RoadMuse.</p>
            </div>
            <dl class="facts">
                <div>
                    <dt>Category</dt>
                    <dd>AI route planning</dd>
                </div>
                <div>
                    <dt>Product</dt>
                    <dd><a href="<?php echo e(APP_URL); ?>" rel="noopener">roadmuse.ai</a></dd>
                </div>
                <div>
                    <dt>This website</dt>
                    <dd>Public introduction</dd>
                </div>
                <div>
                    <dt>A route leaves as</dt>
                    <dd>A handoff to a navigator, or a file of the path</dd>
                </div>
            </dl>
        </div>
    </section>

    <section class="section section--tight" aria-labelledby="copy-title">
        <div class="shell">
            <div class="section-head">
                <p class="kicker">For a citation</p>
                <h2 id="copy-title">A description you can use whole</h2>
            </div>
            <figure class="boilerplate">
                <blockquote id="boilerplate"><?php echo e(press_boilerplate()); ?></blockquote>
                <button class="button button--ghost" type="button" data-copy="#boilerplate">Copy this description</button>
            </figure>
        </div>
    </section>

    <section class="section" aria-labelledby="wont-title">
        <div class="shell prose prose--wide">
            <h2 id="wont-title">What this site will not invent</h2>
            <ul class="plain-list">
                <li>No customer counts, no star ratings, and no quotes we did not receive.</li>
                <li>No promise that every navigator will honor every bend of a plan. The product page says which handoffs carry stops, and which carry a destination.</li>
                <li>No claim that this website is the app. Location, saved trips, and voice transcription belong to the product at roadmuse.ai, and they are described there by using it.</li>
            </ul>
            <p><a href="<?php echo e(url('/contact.php')); ?>">Write to us</a> for press, a partnership, or a question about the product.</p>
        </div>
    </section>
</main>
<?php require APP_PATH . '/footer.php'; ?>
