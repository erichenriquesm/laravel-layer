<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\Modules\Auth\Models\User>
 */
class UserFactory extends Factory
{
    protected $model = \Modules\Auth\Models\User::class;

    public function definition(): array
    {
        $issuer = 'https://identity.example.test/realms/test';
        $subject = fake()->uuid();

        return [
            'identity_key' => hash('sha256', $issuer."\0".$subject),
            'issuer' => $issuer,
            'subject' => $subject,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
        ];
    }
}
