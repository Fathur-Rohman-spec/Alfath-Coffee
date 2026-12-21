<?php

namespace App\Domain\Akun\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthService
{
    /**
     * @return array{token: string, user: User}
     *
     * @throws ValidationException
     */
    public function login(string $username, string $password): array
    {
        $user = User::where('username', $username)->first();

        // Satu pesan untuk username salah maupun kata sandi salah.
        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'username' => 'Username atau kata sandi salah.',
            ]);
        }

        // Dicek setelah kata sandi benar: status akun tidak bocor ke orang asing.
        if (! $user->isAktif()) {
            throw ValidationException::withMessages([
                'username' => 'Akun dinonaktifkan. Hubungi Owner.',
            ]);
        }

        return [
            'token' => $user->createToken('kasir')->plainTextToken,
            'user' => $user,
        ];
    }

    public function logout(User $user): void
    {
        $token = $user->currentAccessToken();

        // Pada uji dengan Sanctum::actingAs token bersifat sementara (bukan baris DB).
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }
    }
}
