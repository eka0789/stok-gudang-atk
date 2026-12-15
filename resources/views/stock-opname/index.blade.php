@extends('layouts.app')

@section('title', 'Stock Opname')
@section('page-title', 'Stock Opname (Hitung Fisik)')
@section('page-subtitle', 'Masukkan hasil hitung fisik di rak gudang. Sistem menghitung selisih terhadap saldo sistem dan membuat penyesuaian otomatis.')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5">
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-6">
                <h2 class="text-base font-bold text-slate-900 mb-1">Input Hasil Hitung Fisik</h2>
                <p class="text-xs text-slate-500 mb-5">Saldo sistem dihitung otomatis sesuai tanggal opname yang dipilih.</p>

                <form
                    method="POST"
                    action="{{ route('stock-opname.store') }}"
                    data-prevent-double-submit
                    data-opname-form
                    data-system-stock-url="{{ route('stock-opname.system-stock') }}"
                    class="space-y-4"
                >
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

                    <div>
                        <label for="item_id" class="block text-sm font-medium text-slate-700 mb-1.5">Barang *</label>
                        <select id="item_id" name="item_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                            <option value="">-- Pilih Barang ATK --</option>
                            @foreach ($items as $item)
                                <option value="{{ $item->id }}" @selected((string) old('item_id') === (string) $item->id)>
                                    [{{ $item->code }}] {{ $item->name }} ({{ $item->unit }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="opname_date" class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Opname *</label>
                            <input
                                id="opname_date"
                                name="opname_date"
                                type="date"
                                max="{{ $today }}"
                                value="{{ old('opname_date', $today) }}"
                                required
                                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm tabular-nums text-slate-900"
                            >
                        </div>

                        <div>
                            <label for="physical_stock" class="block text-sm font-medium text-slate-700 mb-1.5">Jumlah Fisik *</label>
                            <input
                                id="physical_stock"
                                name="physical_stock"
                                type="number"
                                min="0"
                                step="1"
                                value="{{ old('physical_stock') }}"
                                required
                                placeholder="Hasil hitung rak"
                                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm tabular-nums text-slate-900"
                            >
                        </div>
                    </div>

                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5 grid grid-cols-2 gap-3">
                        <div>
                            <span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Saldo Sistem</span>
                            <span data-opname-system class="text-sm font-bold tabular-nums text-slate-900">Pilih barang dan tanggal</span>
                        </div>
                        <div>
                            <span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Perkiraan Selisih</span>
                            <span data-opname-diff class="text-sm font-semibold tabular-nums text-slate-600">—</span>
                        </div>
                    </div>

                    <div>
                        <label for="notes" class="block text-sm font-medium text-slate-700 mb-1.5">Catatan Hasil Opname *</label>
                        <textarea
                            id="notes"
                            name="notes"
                            rows="2"
                            required
                            placeholder="Contoh: Hitung fisik rak A akhir bulan; 1 dus kemasan rusak"
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400"
                        >{{ old('notes') }}</textarea>
                    </div>

                    <button
                        type="submit"
                        data-loading-text="Menyimpan..."
                        class="btn-interactive w-full inline-flex items-center justify-center rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 shadow-xs"
                    >
                        <span data-submit-label>Simpan Hasil Opname</span>
                    </button>
                </form>
            </div>
        </div>

        <div class="lg:col-span-7">
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200/80">
                    <h2 class="text-sm font-bold text-slate-900">Riwayat Stock Opname</h2>
                    <p class="text-xs text-slate-500">Setiap selisih otomatis tercatat sebagai transaksi penyesuaian opname</p>
                </div>

                @if ($opnames->isEmpty())
                    <div class="p-10 text-center">
                        <p class="text-sm font-semibold text-slate-700">Belum ada riwayat stock opname.</p>
                        <p class="mt-1 text-xs text-slate-500">Gunakan formulir di sebelah kiri saat melakukan cek fisik barang di gudang.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    <th class="px-4 py-2.5">Tanggal</th>
                                    <th class="px-4 py-2.5">Barang</th>
                                    <th class="px-4 py-2.5 text-right">Sistem</th>
                                    <th class="px-4 py-2.5 text-right">Fisik</th>
                                    <th class="px-4 py-2.5 text-right">Selisih</th>
                                    <th class="px-4 py-2.5">Petugas</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($opnames as $opn)
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600 tabular-nums">
                                            {{ $opn->opname_date->format('d/m/Y') }}
                                            <span class="block font-mono text-[10px] text-slate-400">{{ $opn->opname_code }}</span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <a href="{{ route('items.show', $opn->item_id) }}" class="font-semibold text-slate-900 hover:text-teal-700">
                                                {{ $opn->item->name }}
                                            </a>
                                            <span class="block text-xs text-slate-500">{{ $opn->notes }}</span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-right tabular-nums text-slate-600">
                                            {{ number_format($opn->system_stock) }}
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-right font-semibold tabular-nums text-slate-900">
                                            {{ number_format($opn->physical_stock) }}
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-right font-bold tabular-nums {{ $opn->difference === 0 ? 'text-emerald-700' : ($opn->difference > 0 ? 'text-blue-700' : 'text-amber-700') }}">
                                            {{ $opn->difference > 0 ? '+' . $opn->difference : $opn->difference }} {{ $opn->item->unit }}
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600">
                                            {{ $opn->user?->name ?? '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="px-4 py-3 border-t border-slate-200/80">
                        {{ $opnames->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
