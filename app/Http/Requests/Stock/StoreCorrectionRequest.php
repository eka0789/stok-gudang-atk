<?php

declare(strict_types=1);

namespace App\Http\Requests\Stock;

use App\Models\StockTransaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCorrectionRequest extends FormRequest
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
            'reference_transaction_id' => ['required', 'integer', 'exists:stock_transactions,id'],
            'direction' => [
                'required',
                'string',
                Rule::in([StockTransaction::DIRECTION_IN, StockTransaction::DIRECTION_OUT]),
            ],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['required', 'string', 'min:5', 'max:500'],
            'idempotency_key' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reference_transaction_id.required' => 'Transaksi rujukan tidak ditemukan.',
            'reference_transaction_id.exists' => 'Transaksi rujukan tidak valid.',
            'direction.required' => 'Pilih jenis koreksi (Tambah atau Kurang).',
            'direction.in' => 'Jenis koreksi tidak valid.',
            'quantity.required' => 'Jumlah koreksi wajib diisi.',
            'quantity.integer' => 'Jumlah koreksi harus berupa angka bulat.',
            'quantity.min' => 'Jumlah koreksi minimal 1.',
            'transaction_date.required' => 'Tanggal koreksi wajib diisi.',
            'transaction_date.date' => 'Format tanggal koreksi tidak valid.',
            'transaction_date.before_or_equal' => 'Tanggal koreksi tidak boleh melebihi hari ini.',
            'notes.required' => 'Alasan koreksi wajib diisi agar dapat ditelusuri.',
            'notes.min' => 'Alasan koreksi minimal 5 karakter.',
            'idempotency_key.required' => 'Kunci pengiriman formulir tidak valid. Silakan muat ulang halaman.',
        ];
    }
}
