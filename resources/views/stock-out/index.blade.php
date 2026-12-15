@extends('layouts.app')

@section('title', 'Barang Keluar')
@section('page-title', 'Catat Barang Keluar')
@section('page-subtitle', 'Sistem menolak pengeluaran yang melebihi saldo dan mencegah stok minus termasuk untuk tanggal mundur.')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5">
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-6">
                <h2 class="text-base font-bold text-slate-900 mb-1">Formulir Barang Keluar</h2>
                <p class="text-xs text-slate-500 mb-5">Pastikan jumlah tidak melebihi saldo tersedia.</p>

                <form method="POST" action="{{ route('stock-out.store') }}" data-prevent-double-submit class="space-y-4">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

                    <div>
                        <label for="item_id" class="block text-sm font-medium text-slate-700 mb-1.5">Barang *</label>
                        <select
                            id="item_id"
                            name="item_id"
                            data-stock-out-select
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900"
                        >
                            <option value="">-- Pilih Barang ATK --</option>
                            @foreach ($items as $item)
                                <option
                                    value="{{ $item->id }}"
                                    data-stock="{{ $item->current_stock }}"
                                    data-unit="{{ $item->unit }}"
                                    @selected((string) old('item_id', request('item_id')) === (string) $item->id)
                                >
                                    [{{ $item->code }}] {{ $item->name }} (Saldo: {{ $item->current_stock }} {{ $item->unit }})
                                </option>
                            @endforeach
                        </select>
                        <p data-stock-out-hint class="mt-1.5 text-xs text-slate-500">Pilih barang untuk melihat saldo tersedia saat ini.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="transaction_date" class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Keluar *</label>
                            <input
                                id="transaction_date"
                                name="transaction_date"
                                type="date"
                                max="{{ $today }}"
                                value="{{ old('transaction_date', $today) }}"
                                required
                                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm tabular-nums text-slate-900"
                            >
                        </div>

                        <div>
                            <label for="quantity" class="block text-sm font-medium text-slate-700 mb-1.5">Jumlah Keluar *</label>
                            <input
                                id="quantity"
                                name="quantity"
                                type="number"
                                min="1"
                                step="1"
                                data-stock-out-qty
                                value="{{ old('quantity') }}"
                                required
                                placeholder="Contoh: 5"
                                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm tabular-nums text-slate-900"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="destination" class="block text-sm font-medium text-slate-700 mb-1.5">Tujuan *</label>
                        <input
                            id="destination"
                            name="destination"
                            type="text"
                            value="{{ old('destination') }}"
                            required
                            placeholder="Contoh: Penjualan Counter / Order SD Negeri 1"
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400"
                        >
                    </div>

                    <div>
                        <label for="notes" class="block text-sm font-medium text-slate-700 mb-1.5">Keterangan</label>
                        <textarea
                            id="notes"
                            name="notes"
                            rows="2"
                            placeholder="Opsional: nomor nota atau keterangan pengambilan"
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400"
                        >{{ old('notes') }}</textarea>
                    </div>

                    <button
                        type="submit"
                        data-loading-text="Menyimpan..."
                        class="btn-interactive w-full inline-flex items-center justify-center rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 shadow-xs"
                    >
                        <span data-submit-label>Simpan Barang Keluar</span>
                    </button>
                </form>
            </div>
        </div>

        <div class="lg:col-span-7">
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200/80 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Riwayat Barang Keluar Terbaru</h2>
                        <p class="text-xs text-slate-500">Salah input? Gunakan menu Koreksi pada transaksi terkait</p>
                    </div>
                    <a href="{{ route('transactions.index', ['type' => 'out']) }}" class="text-xs font-semibold text-teal-700 hover:text-teal-900">
                        Filter lengkap
                    </a>
                </div>

                @if ($recentStockOuts->isEmpty())
                    <div class="p-10 text-center">
                        <p class="text-sm font-semibold text-slate-700">Belum ada catatan barang keluar.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    <th class="px-4 py-2.5">Tanggal</th>
                                    <th class="px-4 py-2.5">Barang</th>
                                    <th class="px-4 py-2.5">Tujuan</th>
                                    <th class="px-4 py-2.5 text-right">Jumlah</th>
                                    <th class="px-4 py-2.5">Petugas</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($recentStockOuts as $tx)
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600 tabular-nums">
                                            {{ $tx->transaction_date->format('d/m/Y') }}
                                            <span class="block font-mono text-[10px] text-slate-400">{{ $tx->transaction_code }}</span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <a href="{{ route('items.show', $tx->item_id) }}" class="font-semibold text-slate-900 hover:text-teal-700">
                                                {{ $tx->item->name }}
                                            </a>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="text-slate-700">{{ $tx->destination }}</span>
                                            @if ($tx->notes)
                                                <span class="block text-xs text-slate-500">{{ $tx->notes }}</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-right font-semibold tabular-nums text-red-700">
                                            -{{ number_format($tx->quantity) }} {{ $tx->item->unit }}
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600">
                                            {{ $tx->user?->name ?? '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="px-4 py-3 border-t border-slate-200/80">
                        {{ $recentStockOuts->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
