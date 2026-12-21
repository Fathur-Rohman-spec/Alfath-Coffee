<?php

namespace App\Http\Requests\Menu;

use App\Domain\Menu\Models\MenuCategory;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/** Dipakai untuk tambah dan ubah kategori. */
class MenuCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dibatasi middleware role:owner di rute
    }

    public function rules(): array
    {
        /** @var MenuCategory|null $sendiri */
        $sendiri = $this->route('kategori');

        return [
            'nama_kategori' => [
                'required',
                'string',
                'max:100',
                // Unik tanpa membedakan huruf besar/kecil, di MySQL maupun SQLite uji.
                function (string $atribut, mixed $nilai, Closure $gagal) use ($sendiri) {
                    $sama = MenuCategory::query()
                        ->whereRaw('LOWER(nama_kategori) = ?', [mb_strtolower(trim((string) $nilai))])
                        ->when($sendiri, fn ($q) => $q->where('id', '!=', $sendiri->id))
                        ->exists();

                    if ($sama) {
                        $gagal('Nama kategori sudah dipakai.');
                    }
                },
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->nama_kategori)) {
            $this->merge(['nama_kategori' => trim($this->nama_kategori)]);
        }
    }

    public function messages(): array
    {
        return [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max' => 'Nama kategori maksimal 100 karakter.',
        ];
    }
}
