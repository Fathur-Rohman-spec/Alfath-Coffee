<?php

namespace App\Http\Requests\Pengaturan;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStoreSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dibatasi middleware role:owner di rute
    }

    public function rules(): array
    {
        return [
            'nama_toko' => ['required', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'kontak' => ['nullable', 'string', 'max:50'],
            'nama_wifi' => ['nullable', 'string', 'max:100'],
            'sandi_wifi' => ['nullable', 'string', 'max:100'],
            'teks_ucapan' => ['nullable', 'string', 'max:150'],
            'informasi_tambahan' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'qris_gambar' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_toko.required' => 'Nama toko wajib diisi.',
            'logo.mimes' => 'Logo harus berupa gambar JPG atau PNG.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
            'qris_gambar.mimes' => 'Gambar QRIS harus berupa JPG atau PNG.',
            'qris_gambar.max' => 'Ukuran gambar QRIS maksimal 2 MB.',
        ];
    }
}
