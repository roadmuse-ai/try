<?php
declare(strict_types=1);

use Aws\DynamoDb\DynamoDbClient;
use Aws\DynamoDb\Exception\DynamoDbException;
use Aws\DynamoDb\SessionHandler;
use Aws\Middleware;
use Aws\MockHandler;
use Aws\Result;
use Aws\Command;

$temporary = sys_get_temp_dir() . '/roadmuse-tests-' . bin2hex(random_bytes(6));
mkdir($temporary, 0700);
putenv('SITE_STORAGE_PATH=' . $temporary);
require dirname(__DIR__) . '/app/bootstrap.php';
$checks = 0;
function check(bool $condition, string $description): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException($description);
    }
    $checks++;
}
function client_with_results(array $results): DynamoDbClient
{
    return new DynamoDbClient([
        'region' => 'us-east-1',
        'version' => 'latest',
        'credentials' => ['key' => 'test', 'secret' => 'test'],
        'handler' => new MockHandler($results),
        'retries' => 0,
    ]);
}
try {
    $valid = [
        'name' => 'Test Person', 'email' => 'test@example.com', 'organization' => '',
        'topic' => 'product', 'message' => 'This is a test contact message.', 'website' => '',
        'csrf' => 'valid-token',
    ];
    $_SESSION = ['csrf' => 'valid-token', 'form_started_at' => time() - 5];
    $result = inquiry_receive($valid);
    check($result['saved'], 'Valid inquiry should save.');
    $records = file($temporary . '/inquiries.jsonl', FILE_IGNORE_NEW_LINES);
    check(count($records) === 1, 'One inquiry should be persisted.');
    $record = json_decode($records[0], true, 512, JSON_THROW_ON_ERROR);
    check($record['email'] === $valid['email'] && $record['message'] === $valid['message'], 'Saved inquiry should preserve its contents.');
    check($_SESSION['csrf'] !== 'valid-token', 'Successful submission should rotate CSRF token.');
    check(!isset($_SESSION['form_started_at']), 'Successful submission should consume the form timer.');

    $_SESSION = ['csrf' => 'valid-token', 'form_started_at' => time() - 5];
    check(!inquiry_receive(array_replace($valid, ['csrf' => 'invalid']))['saved'], 'Invalid CSRF must fail.');
    $_SESSION['form_started_at'] = time();
    check(!inquiry_receive($valid)['saved'], 'Submitting immediately must fail.');
    $_SESSION['form_started_at'] = time() - 5;
    $invalid = inquiry_receive(array_replace($valid, ['email' => 'not-an-address', 'topic' => 'invalid', 'message' => 'short']));
    check(isset($invalid['errors']['email'], $invalid['errors']['topic'], $invalid['errors']['message']), 'Invalid fields must receive errors.');
    check(inquiry_receive(array_replace($valid, ['website' => 'bot.example']))['saved'], 'Honeypot should appear successful.');
    check(count(file($temporary . '/inquiries.jsonl')) === 1, 'Rejected and honeypot submissions must not be stored.');

    $history = new Aws\History();
    $client = client_with_results([new Result([])]);
    $client->getHandlerList()->appendSign(Middleware::history($history));
    (new InquiryRepository($temporary, $client, 'test-inquiries'))->save($record);
    check(count($history) === 1 && $history->getLastCommand()->getName() === 'PutItem', 'AWS storage should write to DynamoDB.');
    check($history->getLastCommand()['TableName'] === 'test-inquiries', 'AWS storage should select the configured table.');
    check($history->getLastCommand()['Item']['message']['S'] === $valid['message'], 'DynamoDB should receive the inquiry content.');
    check($history->getLastCommand()['ConditionExpression'] === 'attribute_not_exists(id)', 'Existing inquiry ids must not be overwritten.');
    $failure = new DynamoDbException('Synthetic failure', new Command('PutItem'));
    $failed = false;
    try {
        (new InquiryRepository($temporary, client_with_results([$failure]), 'test-inquiries'))->save($record);
    } catch (DynamoDbException) {
        $failed = true;
    }
    check($failed, 'A failed DynamoDB write must not be reported as saved.');

    // Two independent handler instances model distinct Lambda execution environments.
    $sessionHistory = new Aws\History();
    $writerClient = client_with_results([new Result([])]);
    $writerClient->getHandlerList()->appendSign(Middleware::history($sessionHistory));
    $writer = SessionHandler::fromClient($writerClient, ['table_name' => 'test-sessions', 'session_lifetime' => 3600]);
    $writer->open('', 'PHPSESSID');
    check($writer->write('shared-id', 'csrf|s:5:"token";'), 'Session write should succeed.');
    $item = $sessionHistory->getLastCommand()['Key'];
    foreach ($sessionHistory->getLastCommand()['AttributeUpdates'] as $name => $update) {
        if (isset($update['Value'])) {
            $item[$name] = $update['Value'];
        }
    }
    $readerClient = client_with_results([new Result(['Item' => $item])]);
    $reader = SessionHandler::fromClient($readerClient, ['table_name' => 'test-sessions']);
    $reader->open('', 'PHPSESSID');
    check($reader->read('shared-id') === 'csrf|s:5:"token";', 'Another execution environment must read the saved session.');
    check((int) $item['expires']['N'] > time(), 'Saved sessions must have a future expiration.');
    echo "Passed $checks PHP checks.\n";
} finally {
    foreach (glob($temporary . '/*') as $file) {
        unlink($file);
    }
    rmdir($temporary);
}
