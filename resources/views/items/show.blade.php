@extends('layouts.app')

@section('title', 'Kartu Stok — ' . $item->name)
@section('page-title', 'Kartu Stok: ' . $item->name)
@section('page-subtitle', 'Riwayat lengkap mutasi barang dari awal hingga saat ini beserta petugas pencatat.')

@section('content')
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-5 mb-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="rounded-md bg-slate-100 px-2.5 py-1 font-mono text-xs font-semibold text-slate-700">{{ $item->code }}</span>
                    @if ($item->stockStatus() === 'out_of_stock')
                        <span class="rounded-md bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-800">Habis</span>
                    @elseif ($item->stockStatus() === 'low_stock')
                        <span class="rounded-md bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">Di Bawah Minimum</span>
                    @else
                        <span class="rounded-md bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">Stok Aman</span>
                    @endif
                </div>
                <h2 class="mt-2 text-xl font-bold text-slate-900">{{ $item->name }}</h2>
                <p class="text-xs text-slate-500">
                    Satuan: <span class="font-semibold text-slate-700">{{ $item->unit }}</span> ·
                    Stok Minimum: <span class="font-semibold text-slate-700 tabular-nums">{{ number_format($item->min_stock) }} {{ $item->unit }}</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-right">
                    <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Saldo Saat Ini</span>
                    <span class="text-2xl font-bold tabular-nums {{ $item->isLowStock() ? 'text-amber-700' : 'text-teal-700' }}">
                        {{ number_format($item->current_stock) }} {{ $item->unit }}
                    </span>
                </div>

                <div class="flex items-center gap-2 no-print">
                    <a href="{{ route('stock-in.index', ['item_id' => $item->id]) }}" class="btn-interactive rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        + Masuk
                    </a>
                    <a href="{{ route('stock-out.index', ['item_id' => $item->id]) }}" class="btn-interactive rounded-lg bg-teal-700 px-3 py-2 text-xs font-semibold text-white hover:bg-teal-800">
                        - Keluar
                    </a>
                    <a href="{{ route('items.edit', $item) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50">
                        Ubah Data
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200/80 flex items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Riwayat Transaksi Barang (Permanen)</h3>
                <p class="text-xs text-slate-500">Transaksi yang tersimpan tidak dapat diubah atau dihapus. Salah input dikoreksi dengan transaksi koreksi baru.</p>
            </div>
            <button type="button" data-print-button class="no-print rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                Cetak Kartu Stok
            </button>
        </div>

        @if (empty($ledgerRows))
            <div class="p-10 text-center">
                <p class="text-sm font-semibold text-slate-800">Belum ada pergerakan stok untuk barang ini.</p>
                <p class="mt-1 text-xs text-slate-500">Catat Barang Masuk pertama untuk memulai kartu stok.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Kode Transaksi</th>
                            <th class="px-4 py-3">Jenis</th>
                            <th class="px-4 py-3">Supplier / Tujuan / Ref</th>
                            <th class="px-4 py-3 text-right">Masuk</th>
                            <th class="px-4 py-3 text-right">Keluar</th>
                            <th class="px-4 py-3 text-right">Saldo</th>
                            <th class="px-4 py-3">Petugas</th>
                            <th class="px-4 py-3 text-right no-print">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($ledgerRows as $row)
                            @php $tx = $row['transaction']; @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600 tabular-nums">
                                    {{ $tx->transaction_date->format('d/m/Y') }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap font-mono text-xs text-slate-700">
                                    {{ $tx->transaction_code }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold {{ $tx->direction === 'in' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                        {{ $tx->typeLabel() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="font-medium text-slate-800">{{ $tx->partyLabel() }}</span>
                                    @if ($tx->notes)
                                        <span class="block text-xs text-slate-500">{{ $tx->notes }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right font-semibold tabular-nums text-emerald-700">
                                    {{ $tx->direction === 'in' ? '+' . number_format($tx->quantity) : '-' }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right font-semibold tabular-nums text-red-700">
                                    {{ $tx->direction === 'out' ? '-' . number_format($tx->quantity) : '-' }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right font-bold tabular-nums text-slate-900">
                                    {{ number_format($row['running_balance']) }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600">
                                    {{ $tx->user?->name ?? '-' }}
                                    <span class="block text-[10px] text-slate-400 tabular-nums">{{ $tx->created_at->format('d/m H:i') }}</span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right no-print">
                                    <a
                                        href="{{ route('transactions.correction.create', $tx) }}"
                                        class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100"
                                    >
                                        Koreksi
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
