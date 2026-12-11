<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$page = [
    'title' => 'Product · RoadMuse',
    'description' => 'How a RoadMuse trip moves from a spoken request to a route you can explain, then to the navigator that can carry it.',
    'current' => 'product',
];

require APP_PATH . '/header.php';
?>
<main id="content">
    <header class="page-intro">
        <div class="shell">
            <p class="kicker">Product</p>
            <h1>Plan in language. Drive in the app you trust.</h1>
            <p class="lede">RoadMuse is the part of the trip that happens before the turn-by-turn voice starts. You describe the day. It builds a route, shows its reasoning, and passes the plan on.</p>
        </div>
    </header>

    <section class="section" aria-labelledby="flow-title">
        <div class="shell flow">
            <div>
                <h2 id="flow-title">What you bring</h2>
                <ul class="plain-list">
                    <li>A trip you can say out loud, or type. “Dictate your first trip” is a real door into the product.</li>
                    <li>Preferences you want kept — a usual commute, a road you insist on, a rule for one afternoon only.</li>
                    <li>Places you already know, saved so the next plan can start from them.</li>
                    <li>A question about the route itself: was this traffic, a toll, or a preference you set?</li>
                </ul>
            </div>
            <div class="plate">
                <p class="slip__kicker">A request, intact</p>
                <p class="plate__quote">When I’m driving from Washington to home, prefer Exit 26.</p>
                <p>Specific on purpose. The plan should be able to hold a detail like that, and to say when a navigator on the other side may not.</p>
            </div>
        </div>
    </section>

    <section class="band" aria-labelledby="does-title">
        <div class="shell">
            <h2 id="does-title">What RoadMuse does with it</h2>
            <ol class="steps">
                <li>
                    <p class="mile">01</p>
                    <h3>Builds the route</h3>
                    <p>Stops, order, and the kind of place you asked to find along the way — a kid-friendly lunch, a flat bike ride, a truck route with a height in the sentence.</p>
                </li>
                <li>
                    <p class="mile">02</p>
                    <h3>Shows its work</h3>
                    <p>You can read why a route was chosen before you drive it, including when a preference is only partly understood and needs another pass.</p>
                </li>
                <li>
                    <p class="mile">03</p>
                    <h3>Picks a handoff</h3>
                    <p>Different navigators carry different amounts of the plan. RoadMuse recommends one, and you can choose another with your eyes open.</p>
                </li>
            </ol>
        </div>
    </section>

    <section class="section" aria-labelledby="limits-title">
        <div class="shell">
            <div class="section-head">
                <p class="kicker">Stated plainly</p>
                <h2 id="limits-title">A handoff is only as faithful as the app that receives it</h2>
                <p class="lede lede--short">After you leave RoadMuse, the other app is driving. If it recalculates, the plan can change. That is why the comparison exists, and why a route file exists for the trips where the corridor is the instruction.</p>
            </div>
            <ul class="limits">
                <?php foreach (navigators() as $nav) : ?>
                    <li>
                        <h3><?php echo e($nav['name']); ?></h3>
                        <p><?php echo e($nav['summary']); ?></p>
                        <p class="limit"><?php echo e($nav['limit']); ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>

    <section class="close">
        <div class="shell">
            <p class="kicker">Try the product</p>
            <h2>Say the trip. Read the route. Then go.</h2>
            <div class="actions">
                <a class="button" href="<?php echo e(APP_URL); ?>" rel="noopener">Open the app <span aria-hidden="true">→</span></a>
                <a class="button button--ghost" href="<?php echo e(url('/about.php')); ?>">About the company site</a>
            </div>
        </div>
    </section>
</main>
<?php require APP_PATH . '/footer.php'; ?>
