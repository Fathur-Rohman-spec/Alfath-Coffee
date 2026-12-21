<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'username' => fake()->unique()->regexify('[a-z0-9_]{8,12}'),
            'password' => static::$password ??= Hash::make('password'),
            'role' => User::ROLE_KARYAWAN,
            'status_aktif' => User::STATUS_AKTIF,
            'remember_token' => Str::random(10),
        ];
    }

    public function owner(): static
    {
        return $this->state(fn () => ['role' => User::ROLE_OWNER]);
    }

    public function nonaktif(): static
    {
        return $this->state(fn () => ['status_aktif' => User::STATUS_NONAKTIF]);
    }
}
