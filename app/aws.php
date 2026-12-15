<?php
declare(strict_types=1);

use Aws\DynamoDb\DynamoDbClient;
use Aws\DynamoDb\Marshaler;

function site_dynamodb(): DynamoDbClient
{
    static $client;
    return $client ??= new DynamoDbClient([
        'version' => 'latest',
        'region' => getenv('AWS_REGION') ?: 'us-east-1',
        'http' => ['connect_timeout' => 2, 'timeout' => 5],
        'retries' => 2,
    ]);
}

final class InquiryRepository
{
    public function __construct(
        private readonly string $directory,
        private readonly ?DynamoDbClient $client = null,
        private readonly string $table = '',
    ) {
    }

    public function save(array $record): void
    {
        if ($this->client !== null) {
            if ($this->table === '') {
                throw new RuntimeException('Inquiry table is not configured.');
            }
            $this->client->putItem([
                'TableName' => $this->table,
                'Item' => (new Marshaler())->marshalItem($record),
                'ConditionExpression' => 'attribute_not_exists(id)',
            ]);
            return;
        }

        if (!is_dir($this->directory) && !mkdir($this->directory, 0700, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Cannot create inquiry directory.');
        }
        $line = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
        if (file_put_contents($this->directory . '/inquiries.jsonl', $line, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Cannot save inquiry.');
        }
    }
}
