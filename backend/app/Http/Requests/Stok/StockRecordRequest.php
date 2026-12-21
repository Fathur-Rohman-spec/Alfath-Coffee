<?php

namespace App\Http\Requests\Stok;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Catat stok satu bahan (JSON). */
class StockRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ingredient_id' => ['required', 'integer', Rule::exists('ingredients', 'id')->whereNull('deleted_at')],
            'jenis' => ['required', Rule::in(['opening', 'closing'])],
            'jumlah' => ['required', 'numeric', 'min:0', 'max:9999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'ingredient_id.required' => 'Pilih bahan.',
            'ingredient_id.exists' => 'Bahan tidak ditemukan atau sudah dihapus.',
            'jenis.required' => 'Pilih jenis input: opening atau closing.',
            'jenis.in' => 'Jenis input harus opening atau closing.',
            'jumlah.required' => 'Jumlah wajib diisi.',
            'jumlah.min' => 'Jumlah tidak boleh negatif.',
        ];
    }
}
