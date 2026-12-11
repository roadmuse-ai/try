<?php
declare(strict_types=1);

function inquiry_topics(): array
{
    return [
        'press' => 'Press or a public question',
        'partnership' => 'Partnership',
        'product' => 'The product',
        'other' => 'Something else',
    ];
}

function inquiry_receive(array $post): array
{
    $old = [
        'name' => clip_text(trim((string) ($post['name'] ?? '')), 80),
        'email' => clip_text(trim((string) ($post['email'] ?? '')), 120),
        'organization' => clip_text(trim((string) ($post['organization'] ?? '')), 120),
        'topic' => trim((string) ($post['topic'] ?? '')),
        'message' => clip_text(trim((string) ($post['message'] ?? '')), 4000),
    ];

    if (trim((string) ($post['website'] ?? '')) !== '') {
        return ['saved' => true, 'errors' => [], 'old' => $old];
    }

    $errors = [];
    $token = $post['csrf'] ?? '';
    $sessionToken = $_SESSION['csrf'] ?? '';

    if (!is_string($token) || !is_string($sessionToken) || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
        $errors['_form'] = 'This form expired. Refresh the page and send it again.';
    }

    $started = (int) ($_SESSION['form_started_at'] ?? 0);
    if (!isset($errors['_form']) && ($started === 0 || (time() - $started) < 2)) {
        $errors['_form'] = 'Wait a moment and send the form again.';
    }

    if (text_length($old['name']) < 2) {
        $errors['name'] = 'Add your name.';
    }

    $emailOk = filter_var($old['email'], FILTER_VALIDATE_EMAIL) !== false
        && !preg_match('/[\r\n]/', $old['email'])
        && text_length($old['email']) <= 120;

    if (!$emailOk) {
        $errors['email'] = 'Enter a real email address so a reply can reach you.';
    }

    if (text_length(trim((string) ($post['organization'] ?? ''))) > 120) {
        $errors['organization'] = 'Keep the organization name under 120 characters.';
    }

    if (!isset(inquiry_topics()[$old['topic']])) {
        $errors['topic'] = 'Choose what this note is about.';
    }

    if (text_length($old['message']) < 10) {
        $errors['message'] = 'Write at least a sentence so we know how to help.';
    }

    if ($errors !== []) {
        return ['saved' => false, 'errors' => $errors, 'old' => $old];
    }

    $record = [
        'id' => bin2hex(random_bytes(8)),
        'created_at' => gmdate('c'),
        'name' => $old['name'],
        'email' => $old['email'],
        'organization' => $old['organization'],
        'topic' => $old['topic'],
        'message' => $old['message'],
    ];

    if (!inquiry_store($record)) {
        $errors['_form'] = 'The message could not be saved. Try again in a moment.';
        return ['saved' => false, 'errors' => $errors, 'old' => $old];
    }

    if (CONTACT_TO !== '') {
        inquiry_mail($record);
    }

    unset($_SESSION['form_started_at']);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));

    return ['saved' => true, 'errors' => [], 'old' => $old];
}

function inquiry_store(array $record): bool
{
    if (!is_dir(STORAGE_PATH) && !mkdir(STORAGE_PATH, 0755, true) && !is_dir(STORAGE_PATH)) {
        return false;
    }

    try {
        $line = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
    } catch (JsonException) {
        return false;
    }

    return file_put_contents(STORAGE_PATH . '/inquiries.jsonl', $line, FILE_APPEND | LOCK_EX) !== false;
}

function inquiry_mail(array $record): void
{
    $subject = 'RoadMuse website inquiry: ' . (inquiry_topics()[$record['topic']] ?? 'Note');
    $body = implode("\n", [
        'Name: ' . $record['name'],
        'Email: ' . $record['email'],
        'Organization: ' . ($record['organization'] !== '' ? $record['organization'] : '—'),
        'Topic: ' . (inquiry_topics()[$record['topic']] ?? $record['topic']),
        '',
        $record['message'],
    ]);

    $headers = [
        'Content-Type: text/plain; charset=UTF-8',
        'Reply-To: ' . $record['email'],
    ];

    @mail(CONTACT_TO, $subject, $body, implode("\r\n", $headers));
}
