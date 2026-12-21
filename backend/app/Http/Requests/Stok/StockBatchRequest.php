<?php

namespace App\Http\Requests\Stok;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Input stok banyak bahan sekaligus (layar "Input Stok"). */
class StockBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'jenis' => ['required', Rule::in(['opening', 'closing'])],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.ingredient_id' => [
                'required', 'integer', 'distinct',
                Rule::exists('ingredients', 'id')->whereNull('deleted_at'),
            ],
            'items.*.jumlah' => ['required', 'numeric', 'min:0', 'max:9999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis.required' => 'Pilih jenis input: opening atau closing.',
            'jenis.in' => 'Jenis input harus opening atau closing.',
            'items.required' => 'Isi minimal satu bahan.',
            'items.min' => 'Isi minimal satu bahan.',
            'items.*.ingredient_id.exists' => 'Ada bahan yang tidak ditemukan atau sudah dihapus.',
            'items.*.ingredient_id.distinct' => 'Satu bahan hanya boleh muncul sekali.',
            'items.*.jumlah.required' => 'Jumlah wajib diisi.',
            'items.*.jumlah.min' => 'Jumlah tidak boleh negatif.',
        ];
    }
}
