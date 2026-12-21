<?php

namespace App\Domain\Akun\Services;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserService
{
    public function paginate(?string $q, int $perPage = 15): LengthAwarePaginator
    {
        return User::query()
            ->when($q, function ($query, $q) {
                $query->where(function ($w) use ($q) {
                    $w->where('nama', 'like', "%{$q}%")
                        ->orWhere('username', 'like', "%{$q}%");
                });
            })
            ->orderBy('id')
            ->paginate($perPage);
    }

    /**
     * @param  array{nama: string, username: string, password: string, role: string, status_aktif?: string}  $data
     */
    public function create(array $data): User
    {
        return User::create($data + ['status_aktif' => User::STATUS_AKTIF]);
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function update(User $actor, User $target, array $data): User
    {
        $role = $data['role'] ?? $target->role;
        $status = $data['status_aktif'] ?? $target->status_aktif;

        // Pelaku tidak boleh mengunci dirinya sendiri.
        if ($actor->is($target)) {
            if ($role !== $target->role) {
                throw $this->gagal('role', 'Anda tidak dapat mengubah peran akun sendiri.');
            }
            if ($status !== $target->status_aktif) {
                throw $this->gagal('status_aktif', 'Anda tidak dapat menonaktifkan akun sendiri.');
            }
        }

        // Selalu sisakan minimal satu Owner aktif.
        if ($this->terakhirOwnerAktif($target)
            && ($role !== User::ROLE_OWNER || $status !== User::STATUS_AKTIF)) {
            throw $this->gagal('role', 'Owner aktif terakhir tidak boleh diturunkan atau dinonaktifkan.');
        }

        // Password kosong = tidak diganti.
        if (empty($data['password'])) {
            unset($data['password']);
        }

        DB::transaction(function () use ($actor, $target, $data, $status) {
            $target->update($data);

            // Akun lain yang dinonaktifkan atau diganti password-nya harus login ulang.
            $perluCabut = isset($data['password']) || $status === User::STATUS_NONAKTIF;
            if ($perluCabut && ! $actor->is($target)) {
                $target->tokens()->delete();
            }
        });

        return $target->refresh();
    }

    /**
     * Hapus permanen (keputusan T12). Riwayat order dan stok tetap ada karena
     * tabel-tabel itu menyimpan snapshot nama dan FK-nya nullOnDelete.
     *
     * @throws ValidationException
     */
    public function delete(User $actor, User $target): void
    {
        if ($actor->is($target)) {
            throw $this->gagal('user', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if ($this->terakhirOwnerAktif($target)) {
            throw $this->gagal('user', 'Owner aktif terakhir tidak boleh dihapus.');
        }

        DB::transaction(function () use ($target) {
            // Token Sanctum memakai relasi polimorfik tanpa FK, jadi dibersihkan manual.
            $target->tokens()->delete();
            $target->delete();
        });
    }

    private function terakhirOwnerAktif(User $user): bool
    {
        if (! $user->isOwner() || ! $user->isAktif()) {
            return false;
        }

        return ! User::query()
            ->where('role', User::ROLE_OWNER)
            ->where('status_aktif', User::STATUS_AKTIF)
            ->whereKeyNot($user->getKey())
            ->exists();
    }

    private function gagal(string $kolom, string $pesan): ValidationException
    {
        return ValidationException::withMessages([$kolom => $pesan]);
    }
}
