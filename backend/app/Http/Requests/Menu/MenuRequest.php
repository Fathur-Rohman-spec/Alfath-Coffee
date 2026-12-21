<?php

namespace App\Http\Requests\Menu;

use Illuminate\Foundation\Http\FormRequest;

/** Dipakai untuk tambah dan ubah menu (multipart/form-data). */
class MenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dibatasi middleware role:owner di rute
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:menu_categories,id'],
            'nama_menu' => ['required', 'string', 'max:150'],
            'harga_beli_hpp' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'harga_jual' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'status_aktif' => ['sometimes', 'boolean'],
            'gambar' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Formulir multipart mengirim teks; terima juga "true"/"false" untuk sakelar aktif.
        if (is_string($this->status_aktif) && in_array($this->status_aktif, ['true', 'false'], true)) {
            $this->merge(['status_aktif' => $this->status_aktif === 'true']);
        }
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Pilih kategori dari daftar.',
            'category_id.exists' => 'Kategori tidak ditemukan. Muat ulang halaman.',
            'nama_menu.required' => 'Nama menu wajib diisi.',
            'harga_beli_hpp.required' => 'Harga beli (HPP) wajib diisi.',
            'harga_jual.required' => 'Harga jual wajib diisi.',
            'harga_beli_hpp.min' => 'Harga beli (HPP) tidak boleh negatif.',
            'harga_jual.min' => 'Harga jual tidak boleh negatif.',
            'gambar.mimes' => 'Gambar harus berupa JPG atau PNG.',
            'gambar.max' => 'Ukuran gambar maksimal 2 MB.',
        ];
    }
}
