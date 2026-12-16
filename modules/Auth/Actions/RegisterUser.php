<?php

declare(strict_types=1);

namespace Modules\Auth\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\Auth\Contracts\RegisterUserContract;
use Modules\Auth\DTOs\RegisterUserDTO;
use Modules\Auth\DTOs\UserDTO;
use Modules\Auth\Events\UserRegistered;
use Modules\Auth\Models\User;

class RegisterUser implements RegisterUserContract
{
    public function handle(RegisterUserDTO $input): UserDTO
    {
        $user = DB::transaction(function () use ($input) {
            $user = User::create([
                'name'     => $input->name,
                'email'    => $input->email,
                'password' => Hash::make($input->password),
            ]);

            DB::table('auth_outbox')->insert([
                'event' => UserRegistered::class,
                'aggregate_id' => $user->id,
                'created_at' => now(),
            ]);

            return $user;
        });

        return UserDTO::fromModel($user);
    }
}
