<?php

namespace App\Http\Requests\Stok;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Tambah dan ubah bahan (multipart/form-data). */
class IngredientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Owner dan Karyawan boleh mengelola stok (matriks hak akses)
    }

    public function rules(): array
    {
        return [
            'nama_bahan' => [
                'required', 'string', 'max:100',
                // Nama unik di antara bahan yang masih aktif; bahan terhapus tidak menghalangi.
                Rule::unique('ingredients', 'nama_bahan')->whereNull('deleted_at')->ignore($this->route('ingredient')),
            ],
            'satuan' => ['required', Rule::in(['gr', 'kg', 'ml', 'liter', 'pcs'])],
            'stok_minimum' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'stok_awal' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'gambar' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_bahan.required' => 'Nama bahan wajib diisi.',
            'nama_bahan.unique' => 'Nama bahan sudah dipakai.',
            'satuan.required' => 'Pilih satuan.',
            'satuan.in' => 'Satuan harus gr, kg, ml, liter, atau pcs.',
            'stok_minimum.required' => 'Batas minimum wajib diisi.',
            'stok_minimum.min' => 'Batas minimum tidak boleh negatif.',
            'stok_awal.min' => 'Stok awal tidak boleh negatif.',
            'gambar.mimes' => 'Gambar harus berupa JPG atau PNG.',
            'gambar.max' => 'Ukuran gambar maksimal 2 MB.',
        ];
    }
}
