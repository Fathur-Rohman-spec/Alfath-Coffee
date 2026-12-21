<?php

namespace App\Http\Requests\Akun;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // pembatasan peran dilakukan middleware role:owner di rute
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash:ascii', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'role' => ['required', Rule::in([User::ROLE_OWNER, User::ROLE_KARYAWAN])],
            'status_aktif' => ['sometimes', Rule::in([User::STATUS_AKTIF, User::STATUS_NONAKTIF])],
        ];
    }

    public function messages(): array
    {
        return [
            'username.unique' => 'Username sudah dipakai.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'password.min' => 'Password minimal 8 karakter.',
        ];
    }
}
