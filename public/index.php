<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$page = [
    'title' => 'RoadMuse — Say it, and we’ll route it',
    'description' => 'RoadMuse turns a plain-language trip into a route you can review, then hands it to the navigator you already use.',
    'current' => 'home',
];

require APP_PATH . '/header.php';
?>
<main id="content">
    <section class="hero">
        <div class="shell hero-grid">
            <div>
                <p class="kicker">AI route planning</p>
                <h1>Say it,<br>and we’ll<br><em>route it.</em></h1>
                <p class="lede">Describe the drive the way you would to a person. RoadMuse turns the stops, the limits, and the roads you want to keep into a route you can read before you leave — then opens it where you actually drive.</p>
                <div class="actions">
                    <a class="button" href="<?php echo e(APP_URL); ?>" rel="noopener">Open the app <span aria-hidden="true">→</span></a>
                    <a class="button button--ghost" href="<?php echo e(url('/product.php')); ?>">How a trip moves through</a>
                </div>
                <svg class="hero-road" viewBox="0 0 420 36" aria-hidden="true">
                    <path d="M8 18 H412" fill="none" stroke="#ffcf32" stroke-width="4" stroke-dasharray="16 12"/>
                    <circle cx="8" cy="18" r="6" fill="#1b1004"/>
                    <circle cx="412" cy="18" r="6" fill="#9c5f00"/>
                </svg>
            </div>
            <aside class="slip" aria-labelledby="slip-title">
                <p class="slip__kicker" id="slip-title">Trip slip · No. 01</p>
                <p class="slip__quote" data-slip-prompt aria-live="polite"><?php echo e(sample_prompts()[0]['text']); ?></p>
                <dl class="slip__meta">
                    <div>
                        <dt>Start</dt>
                        <dd>Wherever you are, or an address you name</dd>
                    </div>
                    <div>
                        <dt>Then</dt>
                        <dd>Open it in a navigator that can carry this plan</dd>
                    </div>
                </dl>
                <div class="slip__choices" role="group" aria-label="Sample requests">
                    <?php foreach (sample_prompts() as $index => $prompt) : ?>
                        <button
                            type="button"
                            class="chip<?php echo $index === 0 ? ' is-selected' : ''; ?>"
                            data-prompt="<?php echo e($prompt['text']); ?>"
                            aria-pressed="<?php echo $index === 0 ? 'true' : 'false'; ?>"
                        ><?php echo e($prompt['label']); ?></button>
                    <?php endforeach; ?>
                </div>
            </aside>
        </div>
    </section>

    <section class="band" aria-labelledby="steps-title">
        <div class="shell">
            <h2 id="steps-title">Three moves, then you drive</h2>
            <ol class="steps">
                <li>
                    <p class="mile">01</p>
                    <h3>Say it</h3>
                    <p>Speak or type the trip the way you’d tell a friend. A height limit. A lunch stop a child will tolerate. A road you refuse to leave.</p>
                </li>
                <li>
                    <p class="mile">02</p>
                    <h3>Shape it</h3>
                    <p>Keep the preferences that travel with you, and the ones that belong only to this trip. Ask why a route was chosen before you commit to it.</p>
                </li>
                <li>
                    <p class="mile">03</p>
                    <h3>Hand it off</h3>
                    <p>Pick the app that fits the plan — a simple drive, a long chain of stops, or a file of the corridor when you don’t want the path redrawn.</p>
                </li>
            </ol>
        </div>
    </section>

    <section class="section" aria-labelledby="asks-title">
        <div class="shell">
            <div class="section-head">
                <p class="kicker">In the words people use</p>
                <h2 id="asks-title">Requests a map search box was never built for</h2>
            </div>
            <ul class="asks">
                <?php foreach (trip_examples() as [$quote, $note]) : ?>
                    <li>
                        <blockquote><?php echo e($quote); ?></blockquote>
                        <p><?php echo e($note); ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>

    <section class="section section--tight" aria-labelledby="handoff-title">
        <div class="shell">
            <div class="section-head">
                <p class="kicker">The handoff</p>
                <h2 id="handoff-title">RoadMuse is not another map to live in</h2>
                <p class="lede lede--short">It prepares the route, then gives it to an app you already trust. The right app depends on the plan.</p>
            </div>
            <ul class="handoffs">
                <?php foreach (navigators() as $nav) : ?>
                    <li>
                        <h3><?php echo e($nav['name']); ?></h3>
                        <p><?php echo e($nav['summary']); ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="more-link"><a href="<?php echo e(url('/product.php')); ?>">What each handoff can and cannot carry</a></p>
        </div>
    </section>

    <section class="section" aria-labelledby="keeps-title">
        <div class="shell">
            <div class="section-head">
                <p class="kicker">What stays</p>
                <h2 id="keeps-title">A trip is rarely the first time you’ve explained yourself</h2>
            </div>
            <div class="keeps">
                <?php foreach (kept_things() as $item) : ?>
                    <article>
                        <h3><?php echo e($item['title']); ?></h3>
                        <p><?php echo e($item['text']); ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="close">
        <div class="shell">
            <p class="kicker">The product</p>
            <h2>The road is still yours. This is the brief you give it.</h2>
            <div class="actions">
                <a class="button" href="<?php echo e(APP_URL); ?>" rel="noopener">Open the app <span aria-hidden="true">→</span></a>
                <a class="button button--ghost" href="<?php echo e(url('/contact.php')); ?>">Write to us</a>
            </div>
        </div>
    </section>
</main>
<?php require APP_PATH . '/footer.php'; ?>
