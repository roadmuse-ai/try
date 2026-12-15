<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
site_start_session();

$sent = isset($_GET['sent']) && $_GET['sent'] === '1';
$errors = [];
$old = [
    'name' => '',
    'email' => '',
    'organization' => '',
    'topic' => '',
    'message' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = inquiry_receive($_POST);
    if ($result['saved']) {
        header('Location: ' . url('/contact.php?sent=1'), true, 303);
        exit;
    }
    $errors = $result['errors'];
    $old = $result['old'];
} else {
    $_SESSION['form_started_at'] = time();
}

$page = [
    'title' => 'Contact · RoadMuse',
    'description' => 'Write to RoadMuse about press, a partnership, or the product. The note is stored so a person can reply.',
    'current' => 'contact',
];

require APP_PATH . '/header.php';

$invalid = static function (string $field) use ($errors): string {
    return isset($errors[$field]) ? ' is-invalid' : '';
};
?>
<main id="content">
    <header class="page-intro">
        <div class="shell">
            <p class="kicker">Contact</p>
            <h1>Write to RoadMuse.</h1>
            <p class="lede">For press, a partnership, or a question about the product. If you are trying to plan a trip, <a href="<?php echo e(APP_URL); ?>" rel="noopener">open the app</a> instead — this form does not build a route.</p>
        </div>
    </header>

    <section class="section">
        <div class="shell contact-grid">
            <div class="prose">
                <h2>What happens to a note</h2>
                <p>It is saved on the server that hosts this website so a person can read it and, when a reply is possible, write back to the email you give.</p>
                <p>The form is not a support desk inside the app, and it is not monitored minute to minute.</p>
                <p><a href="<?php echo e(url('/privacy.php')); ?>">Privacy for this website</a></p>
            </div>

            <?php if ($sent) : ?>
                <div class="form-card" role="status">
                    <p class="kicker">Received</p>
                    <h2>Your note is in.</h2>
                    <p>It is stored for the people who run this site. If we can reply, we will use the email you entered.</p>
                    <p><a href="<?php echo e(url('/contact.php')); ?>">Send another note</a></p>
                </div>
            <?php else : ?>
                <form class="form-card" method="post" action="<?php echo e(url('/contact.php')); ?>" novalidate>
                    <?php if (isset($errors['_form'])) : ?>
                        <p class="form-banner" role="alert"><?php echo e($errors['_form']); ?></p>
                    <?php elseif ($errors !== []) : ?>
                        <div class="form-banner" role="alert">
                            <p>Fix the highlighted fields.</p>
                            <ul>
                                <?php foreach ($errors as $field => $message) : ?>
                                    <li><a href="#<?php echo e($field); ?>"><?php echo e($message); ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <div class="hp" aria-hidden="true">
                        <label for="website">Website</label>
                        <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                    </div>
                    <input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>">

                    <div class="field">
                        <label for="name">Name</label>
                        <input id="name" name="name" type="text" maxlength="80" autocomplete="name" required value="<?php echo e($old['name']); ?>" class="<?php echo e(trim($invalid('name'))); ?>"<?php echo isset($errors['name']) ? ' aria-invalid="true" aria-describedby="name-error"' : ''; ?>>
                        <?php if (isset($errors['name'])) : ?><p class="field-error" id="name-error"><?php echo e($errors['name']); ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" maxlength="120" autocomplete="email" required value="<?php echo e($old['email']); ?>" class="<?php echo e(trim($invalid('email'))); ?>"<?php echo isset($errors['email']) ? ' aria-invalid="true" aria-describedby="email-error"' : ''; ?>>
                        <?php if (isset($errors['email'])) : ?><p class="field-error" id="email-error"><?php echo e($errors['email']); ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="organization">Organization <span class="optional">optional</span></label>
                        <input id="organization" name="organization" type="text" maxlength="120" autocomplete="organization" value="<?php echo e($old['organization']); ?>" class="<?php echo e(trim($invalid('organization'))); ?>">
                    </div>
                    <div class="field">
                        <label for="topic">This note is about</label>
                        <select id="topic" name="topic" required class="<?php echo e(trim($invalid('topic'))); ?>"<?php echo isset($errors['topic']) ? ' aria-invalid="true" aria-describedby="topic-error"' : ''; ?>>
                            <option value=""<?php echo $old['topic'] === '' ? ' selected' : ''; ?>>Choose one</option>
                            <?php foreach (inquiry_topics() as $value => $label) : ?>
                                <option value="<?php echo e($value); ?>"<?php echo $old['topic'] === $value ? ' selected' : ''; ?>><?php echo e($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['topic'])) : ?><p class="field-error" id="topic-error"><?php echo e($errors['topic']); ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="message">Message</label>
                        <textarea id="message" name="message" maxlength="4000" required rows="7" class="<?php echo e(trim($invalid('message'))); ?>"<?php echo isset($errors['message']) ? ' aria-invalid="true" aria-describedby="message-error"' : ''; ?>><?php echo e($old['message']); ?></textarea>
                        <?php if (isset($errors['message'])) : ?><p class="field-error" id="message-error"><?php echo e($errors['message']); ?></p><?php endif; ?>
                    </div>
                    <button class="button" type="submit">Send the note</button>
                </form>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php require APP_PATH . '/footer.php'; ?>
