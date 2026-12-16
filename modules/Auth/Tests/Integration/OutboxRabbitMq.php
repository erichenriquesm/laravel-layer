<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Modules\Auth\Contracts\RegisterUserContract;
use Modules\Auth\DTOs\RegisterUserDTO;
use Modules\Auth\Events\UserRegistered;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;
use Symfony\Component\Process\Process;

// Run outside the Pest suite against the development Compose services.
$root = dirname(__DIR__, 4);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

function check(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

function expectPublicationRejected(string $scenario, int $outboxId): void
{
    try {
        Artisan::call('auth:publish-outbox');
    } catch (RuntimeException $error) {
        check(str_contains($error->getMessage(), 'not confirmed'), "$scenario: {$error->getMessage()}");
        check(DB::table('auth_outbox')->where('id', $outboxId)->exists(), "$scenario removed the outbox row.");

        return;
    }

    throw new RuntimeException("$scenario did not fail publication.");
}

$services = [
    config('queue.connections.rabbitmq.hosts.0.host').':'.config('queue.connections.rabbitmq.hosts.0.port'),
    config('database.redis.cache.host').':'.config('database.redis.cache.port'),
];
foreach ($services as $service) {
    $socket = @stream_socket_client('tcp://'.$service, $errno, $error, 2);
    if ($socket === false) {
        fwrite(STDERR, "SKIP: Compose service at $service is unreachable.\n");
        exit(77);
    }
    fclose($socket);
}

// Given an isolated database, cache prefix and RabbitMQ destination.
$queue = 'auth-outbox-test-'.bin2hex(random_bytes(6));
$exchange = $queue.'.events';
$delayQueue = $queue.'.delay.5000';
config([
    'database.default' => 'sqlite',
    'database.connections.sqlite.url' => null,
    'database.connections.sqlite.database' => ':memory:',
    'database.redis.cache.timeout' => 2,
    'database.redis.cache.read_timeout' => 2,
    'cache.default' => 'redis',
    'cache.prefix' => $queue,
    'queue.default' => 'rabbitmq',
    'queue.connections.rabbitmq.queue' => $queue,
    'queue.connections.rabbitmq.options.connection_timeout' => 2,
    'queue.connections.rabbitmq.options.read_timeout' => 3,
    'queue.connections.rabbitmq.options.write_timeout' => 3,
    'queue.connections.rabbitmq.options.channel_rpc_timeout' => 3,
    'queue.connections.rabbitmq.options.queue.exchange' => $exchange,
]);
check(Artisan::call('migrate', ['--force' => true]) === 0, Artisan::output());
$connection = Queue::connection('rabbitmq')->getConnection();
$broker = $connection->channel();
$broker->confirm_select();
$cacheKey = null;
$runWorker = static function () use ($root, $queue): void {
    $worker = new Process([
        PHP_BINARY, 'artisan', 'queue:work', 'rabbitmq', '--once', '--queue='.$queue, '--tries=3', '--timeout=5',
    ], $root, [
        'CACHE_DRIVER' => 'redis',
        'CACHE_PREFIX' => $queue,
        'QUEUE_FAILED_DRIVER' => 'null',
    ], timeout: 12);
    $worker->mustRun();
};

try {
    $broker->exchange_declare($exchange, 'direct');
    $broker->queue_declare($queue, false, true, false, false, false, new AMQPTable([
        'x-max-length' => 1,
        'x-overflow' => 'reject-publish',
    ]));

    $user = $app->make(RegisterUserContract::class)->handle(new RegisterUserDTO(
        name: 'Outbox Integration', email: $queue.'@example.test', password: 'integration-password',
    ));
    $cacheKey = "welcome_sent:{$user->id}";
    $record = DB::table('auth_outbox')->where('aggregate_id', $user->id)->first();
    check($record?->event === UserRegistered::class, 'Registration did not persist the expected outbox event.');
    check(DB::table('users')->where('id', $user->id)->exists(), 'Registration did not persist the user.');

    // When no queue is bound, RabbitMQ returns the mandatory publish before its confirm.
    expectPublicationRejected('Unroutable publish', (int) $record->id);
    check($broker->queue_declare($queue, true)[1] === 0, 'The unbound queue received a job.');

    // When the destination is full, RabbitMQ NACKs instead of dropping the queued message.
    $broker->queue_bind($queue, $exchange, $queue);
    $broker->basic_publish(new AMQPMessage('queue limit fixture'), $exchange, $queue);
    $broker->wait_for_pending_acks(3);
    check($broker->queue_declare($queue, true)[1] === 1, 'The queue limit fixture was not routed.');
    expectPublicationRejected('Broker NACK', (int) $record->id);
    check($broker->basic_get($queue, true)?->getBody() === 'queue limit fixture', 'The original queue entry was lost.');

    // Then retry the same outbox row and let the real worker handle both deliveries.
    check(Artisan::call('auth:publish-outbox') === 0, Artisan::output());
    check(! DB::table('auth_outbox')->where('id', $record->id)->exists(), 'The confirmed outbox row is still pending.');
    check($broker->queue_declare($queue, true)[1] === 1, 'Expected exactly one confirmed job.');
    $runWorker();
    check(Cache::get($cacheKey) === null, 'The listener completed before its retry.');
    check($broker->queue_declare($delayQueue, true)[1] === 1, 'The worker did not release the job to the delay queue.');

    $deadline = hrtime(true) + 10_000_000_000;
    while ($broker->queue_declare($queue, true)[1] === 0) {
        check(hrtime(true) < $deadline, 'The delayed job was not redelivered.');
        usleep(50_000);
    }
    $runWorker();
    check(Cache::get($cacheKey) === true, 'The listener did not complete on redelivery.');
    check($broker->queue_declare($queue, true)[1] === 0, 'The processed job is still queued.');
    fwrite(STDOUT, "PASS: outbox persistence, mandatory return, NACK, confirmed retry and worker redelivery.\n");
} finally {
    try {
        $cleanup = $connection->channel();
        $cleanup->queue_delete($delayQueue);
        $cleanup->queue_delete($queue);
        $cleanup->exchange_delete($exchange);
        $connection->close();
    } finally {
        if ($cacheKey !== null) {
            Cache::forget($cacheKey);
        }
    }
}
