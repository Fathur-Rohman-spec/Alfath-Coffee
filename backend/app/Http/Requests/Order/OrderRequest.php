<?php

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;

/** Validasi bentuk isian saja. Aturan bisnis ada di OrderService. */
class OrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Owner dan Karyawan boleh membuat order
    }

    public function rules(): array
    {
        return [
            'nama_pelanggan' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'tipe_order' => ['required', 'in:dine_in,take_away'],

            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.menu_id' => ['required', 'integer'],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:999'],
            'items.*.tingkat_gula' => ['nullable', 'in:no,less,normal'],
            'items.*.tingkat_es' => ['nullable', 'in:no,less,normal'],
            'items.*.jumlah_shot' => ['nullable', 'integer', 'min:0', 'max:10'],
            'items.*.catatan_tambahan' => ['nullable', 'string', 'max:200'],

            'diskon' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'metode_pembayaran' => ['required', 'in:cash,qris'],
            'jumlah_dibayar' => [
                'required_if:metode_pembayaran,cash',
                'nullable',
                'numeric',
                'min:0',
                'max:999999999999',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'tipe_order.required' => 'Pilih tipe pesanan (Dine in atau Take away).',
            'tipe_order.in' => 'Tipe pesanan tidak dikenal.',
            'items.required' => 'Tambahkan minimal satu menu.',
            'items.min' => 'Tambahkan minimal satu menu.',
            'items.*.jumlah.min' => 'Jumlah minimal 1.',
            'items.*.tingkat_gula.in' => 'Tingkat gula hanya no, normal atau less.',
            'items.*.tingkat_es.in' => 'Tingkat es hanya no, normal atau less.',
            'diskon.min' => 'Diskon tidak boleh negatif.',
            'diskon.numeric' => 'Diskon harus berupa angka (rupiah).',
            'metode_pembayaran.required' => 'Pilih metode pembayaran.',
            'metode_pembayaran.in' => 'Metode pembayaran hanya Tunai atau QRIS.',
            'jumlah_dibayar.required_if' => 'Jumlah dibayar wajib diisi untuk pembayaran tunai.',
        ];
    }
}
