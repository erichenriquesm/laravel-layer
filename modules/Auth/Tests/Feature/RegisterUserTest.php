<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Queue\QueueManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\Auth\Contracts\RegisterUserContract;
use Modules\Auth\DTOs\RegisterUserDTO;
use Modules\Auth\DTOs\UserDTO;
use Modules\Auth\Events\UserRegistered;
use Modules\Auth\Listeners\SendWelcomeNotification;
use Modules\Auth\Models\User;

it('persists the user and returns the UserDTO of the created resource', function () {
    // Given
    $dto = new RegisterUserDTO(
        name: 'Jane Doe',
        email: 'new-user@example.com',
        password: 'secret123',
    );

    // When
    $result = port(RegisterUserContract::class)->handle($dto);

    // Then
    expect($result)->toBeInstanceOf(UserDTO::class);
    expect($result->name)->toBe('Jane Doe');
    expect($result->email)->toBe('new-user@example.com');
    expect($result->id)->toBeGreaterThan(0);
    $this->assertDatabaseHas('users', ['email' => 'new-user@example.com']);
});

it('stores the UserRegistered fact in the outbox with the user', function () {
    // Given
    $dto = new RegisterUserDTO(name: 'Jane Doe', email: 'event@example.com', password: 'secret123');

    // When
    port(RegisterUserContract::class)->handle($dto);

    // Then
    $userId = User::where('email', 'event@example.com')->value('id');
    $this->assertDatabaseHas('auth_outbox', [
        'event' => UserRegistered::class,
        'aggregate_id' => $userId,
    ]);
});

it('keeps the registered fact pending when broker publication fails and retries it later', function () {
    // Given
    $result = port(RegisterUserContract::class)->handle(
        new RegisterUserDTO(name: 'Jane Doe', email: 'retry@example.com', password: 'secret123')
    );
    $record = DB::table('auth_outbox')->where('aggregate_id', $result->id)->first();
    $dispatcher = Mockery::mock(Dispatcher::class);
    $dispatcher->shouldReceive('dispatch')->once()->andThrow(new RuntimeException('Broker unavailable'));
    $this->app->instance(Dispatcher::class, $dispatcher);

    // When
    try {
        $this->artisan('auth:publish-outbox');
        $this->fail('The publication error should be propagated.');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('Broker unavailable');
    }

    // Then
    $this->assertDatabaseHas('users', ['id' => $result->id]);
    $this->assertDatabaseHas('auth_outbox', ['id' => $record->id]);

    $dispatcher = Mockery::mock(Dispatcher::class);
    $dispatcher->shouldReceive('dispatch')->once()->with(Mockery::on(
        fn (UserRegistered $event): bool => $event->userId === $result->id
    ));
    $this->app->instance(Dispatcher::class, $dispatcher);

    $this->artisan('auth:publish-outbox')->assertExitCode(0);
    $this->assertDatabaseMissing('auth_outbox', ['id' => $record->id]);
});

it('keeps the outbox record when RabbitMQ returns the queued event as unroutable', function () {
    $result = port(RegisterUserContract::class)->handle(
        new RegisterUserDTO(name: 'Jane Doe', email: 'unroutable@example.com', password: 'secret123')
    );
    $record = DB::table('auth_outbox')->where('aggregate_id', $result->id)->first();
    $returned = null;
    $nackHandler = null;
    $channel = new class($returned, $nackHandler) {
        public function __construct(private mixed &$returned, private mixed &$nackHandler) {}
        public function confirm_select(): void {}
        public function set_return_listener(callable $listener): void { $this->returned = $listener; }
        public function set_nack_handler(callable $handler): void { $this->nackHandler = $handler; }
        public function wait_for_pending_acks_returns(int $timeout): void { ($this->returned)(312, 'NO_ROUTE', 'events', 'missing', null); }
    };
    $connection = new class($channel) {
        public function __construct(private object $channel) {}
        public function getChannel(): object { return $this->channel; }
    };
    $queues = Mockery::mock(QueueManager::class);
    $queues->shouldReceive('connection')->once()->andReturn($connection);
    $this->app->instance(QueueManager::class, $queues);
    $dispatcher = Mockery::mock(Dispatcher::class);
    $dispatcher->shouldReceive('dispatch')->once();
    $this->app->instance(Dispatcher::class, $dispatcher);

    try {
        $this->artisan('auth:publish-outbox');
        $this->fail('The returned publication should leave the outbox row pending.');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toContain('not confirmed');
    }

    $this->assertDatabaseHas('auth_outbox', ['id' => $record->id]);
});

it('keeps the outbox record when RabbitMQ NACKs the queued event', function () {
    $result = port(RegisterUserContract::class)->handle(
        new RegisterUserDTO(name: 'Jane Doe', email: 'nacked@example.com', password: 'secret123')
    );
    $record = DB::table('auth_outbox')->where('aggregate_id', $result->id)->first();
    $nackHandler = null;
    $channel = new class($nackHandler) {
        public function __construct(private mixed &$nackHandler) {}
        public function confirm_select(): void {}
        public function set_return_listener(callable $listener): void {}
        public function set_nack_handler(callable $handler): void { $this->nackHandler = $handler; }
        public function wait_for_pending_acks_returns(int $timeout): void { ($this->nackHandler)(null); }
    };
    $connection = new class($channel) {
        public function __construct(private object $channel) {}
        public function getChannel(): object { return $this->channel; }
    };
    $queues = Mockery::mock(QueueManager::class);
    $queues->shouldReceive('connection')->once()->andReturn($connection);
    $this->app->instance(QueueManager::class, $queues);
    $dispatcher = Mockery::mock(Dispatcher::class);
    $dispatcher->shouldReceive('dispatch')->once();
    $this->app->instance(Dispatcher::class, $dispatcher);

    try {
        $this->artisan('auth:publish-outbox');
        $this->fail('A NACKed publication should leave the outbox row pending.');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toContain('not confirmed');
    }

    $this->assertDatabaseHas('auth_outbox', ['id' => $record->id]);
});

it('wires the queued welcome listener to the fact in the module provider', function () {
    // Given
    Event::fake();

    // Then
    Event::assertListening(UserRegistered::class, SendWelcomeNotification::class);
});

it('stores the password hashed, never in plain text', function () {
    // Given
    $dto = new RegisterUserDTO(
        name: 'Jane Doe',
        email: 'hash-check@example.com',
        password: 'secret123',
    );

    // When
    port(RegisterUserContract::class)->handle($dto);

    // Then
    $stored = User::where('email', 'hash-check@example.com')->first();
    expect($stored->password)->not->toBe('secret123');
    expect(Hash::check('secret123', $stored->password))->toBeTrue();
});

it('registers through the route and responds 201 with the created resource', function () {
    // Given
    $payload = [
        'name'                  => 'Jane Doe',
        'email'                 => 'route-register@example.com',
        'password'              => 'secret123',
        'password_confirmation' => 'secret123',
    ];

    // When
    $response = $this->postJson('/register', $payload);

    // Then
    $response->assertStatus(201)
        ->assertJsonStructure(['id', 'name', 'email'])
        ->assertJson(['email' => 'route-register@example.com']);
    expect($response->json())->not->toHaveKey('password');
});

it('rejects a registration with no fields at all', function () {
    // Given
    $payload = [];

    // When
    $response = $this->postJson('/register', $payload);

    // Then
    $response->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'email', 'password']);
});

it('rejects an email with an invalid format', function () {
    // Given
    $payload = [
        'name'                  => 'Jane Doe',
        'email'                 => 'not-an-email',
        'password'              => 'secret123',
        'password_confirmation' => 'secret123',
    ];

    // When
    $response = $this->postJson('/register', $payload);

    // Then
    $response->assertStatus(422)->assertJsonValidationErrors(['email']);
});

it('rejects a registration when the password confirmation does not match', function () {
    // Given
    $payload = [
        'name'                  => 'Jane Doe',
        'email'                 => 'mismatch@example.com',
        'password'              => 'secret123',
        'password_confirmation' => 'something-else',
    ];

    // When
    $response = $this->postJson('/register', $payload);

    // Then
    $response->assertStatus(422)->assertJsonValidationErrors(['password']);
});

it('rejects an email that is already taken', function () {
    // Given
    User::create([
        'name'     => 'Already There',
        'email'    => 'duplicated@example.com',
        'password' => Hash::make('secret123'),
    ]);

    $payload = [
        'name'                  => 'Jane Doe',
        'email'                 => 'duplicated@example.com',
        'password'              => 'secret123',
        'password_confirmation' => 'secret123',
    ];

    // When
    $response = $this->postJson('/register', $payload);

    // Then
    $response->assertStatus(422)->assertJsonValidationErrors(['email']);
});
