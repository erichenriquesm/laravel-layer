<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Queue\QueueManager;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Events\UserRegistered;
use PhpAmqpLib\Channel\AMQPChannel;
use WeakMap;

class PublishAuthOutbox extends Command
{
    protected $signature = 'auth:publish-outbox';

    protected $description = 'Publish pending Auth events from the transactional outbox';

    /** @var WeakMap<object, true>|null */
    private static ?WeakMap $confirmChannels = null;

    public function handle(Dispatcher $events, QueueManager $queues): int
    {
        $connection = $queues->connection();
        $channel = method_exists($connection, 'getChannel') ? $connection->getChannel() : null;
        if ($channel instanceof AMQPChannel && ! $channel->is_open()) {
            $channel = $connection->getChannel(true);
        }
        $returned = false;
        $nacked = false;
        if ($channel !== null) {
            $confirmChannels = self::$confirmChannels ??= new WeakMap();
            if (! isset($confirmChannels[$channel])) {
                // php-amqplib resets its delivery tag counter on confirm_select().
                $channel->confirm_select();
                $confirmChannels[$channel] = true;
            }
            $channel->set_return_listener(static function () use (&$returned): void {
                $returned = true;
            });
            $channel->set_nack_handler(static function () use (&$nacked): void {
                $nacked = true;
            });
        }

        DB::table('auth_outbox')->orderBy('id')->chunkById(100, function ($records) use ($events, $channel, &$returned, &$nacked): void {
            foreach ($records as $record) {
                if ($record->event !== UserRegistered::class) {
                    continue;
                }

                $events->dispatch(new UserRegistered((int) $record->aggregate_id));
                if ($channel !== null) {
                    $channel->wait_for_pending_acks_returns(10);
                    if ($returned || $nacked) {
                        throw new \RuntimeException("Outbox event {$record->id} was not confirmed as routed and accepted.");
                    }
                }
                DB::table('auth_outbox')->where('id', $record->id)->delete();
            }
        });

        return self::SUCCESS;
    }
}
