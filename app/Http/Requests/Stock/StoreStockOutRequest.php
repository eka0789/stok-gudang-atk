<?php

declare(strict_types=1);

namespace App\Http\Requests\Stock;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockOutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'item_id' => [
                'required',
                'integer',
                Rule::exists('items', 'id')->where('is_active', true),
            ],
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'destination' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'item_id.required' => 'Pilih barang terlebih dahulu.',
            'item_id.exists' => 'Barang tidak ditemukan atau sedang nonaktif.',
            'transaction_date.required' => 'Tanggal barang keluar wajib diisi.',
            'transaction_date.date' => 'Format tanggal tidak valid.',
            'transaction_date.before_or_equal' => 'Tanggal transaksi tidak boleh melebihi hari ini.',
            'quantity.required' => 'Jumlah barang wajib diisi.',
            'quantity.integer' => 'Jumlah barang harus berupa angka bulat.',
            'quantity.min' => 'Jumlah barang minimal 1.',
            'destination.required' => 'Tujuan barang keluar wajib diisi.',
            'idempotency_key.required' => 'Kunci pengiriman formulir tidak valid. Silakan muat ulang halaman.',
        ];
    }
}
