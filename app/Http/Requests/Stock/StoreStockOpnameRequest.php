<?php

declare(strict_types=1);

namespace App\Http\Requests\Stock;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockOpnameRequest extends FormRequest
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
            'opname_date' => ['required', 'date', 'before_or_equal:today'],
            'physical_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'notes' => ['required', 'string', 'min:3', 'max:500'],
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
            'opname_date.required' => 'Tanggal stock opname wajib diisi.',
            'opname_date.date' => 'Format tanggal stock opname tidak valid.',
            'opname_date.before_or_equal' => 'Tanggal stock opname tidak boleh melebihi hari ini.',
            'physical_stock.required' => 'Hasil hitung fisik wajib diisi.',
            'physical_stock.integer' => 'Hasil hitung fisik harus berupa angka bulat.',
            'physical_stock.min' => 'Hasil hitung fisik tidak boleh kurang dari 0.',
            'notes.required' => 'Catatan/keterangan opname wajib diisi.',
            'notes.min' => 'Catatan/keterangan opname minimal 3 karakter.',
            'idempotency_key.required' => 'Kunci pengiriman formulir tidak valid. Silakan muat ulang halaman.',
        ];
    }
}
