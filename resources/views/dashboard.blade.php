@extends('layouts.app')

@section('title', 'Ringkasan Gudang')
@section('page-title', 'Ringkasan Gudang Toko ATK')
@section('page-subtitle', 'Pantau saldo stok terkini, barang yang perlu segera dipesan ulang, dan aktivitas terbaru petugas.')

@section('content')
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs reveal-item">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Barang Aktif</p>
            <p class="mt-2 text-3xl font-bold text-slate-900 tabular-nums">{{ number_format($totalActiveItems) }}</p>
            <p class="mt-1 text-xs text-slate-500">Jenis barang di gudang</p>
        </div>

        <div class="bg-white rounded-xl border {{ $lowStockCount > 0 ? 'border-amber-300 bg-amber-50/40' : 'border-slate-200/90' }} p-5 shadow-2xs reveal-item">
            <p class="text-xs font-semibold uppercase tracking-wide {{ $lowStockCount > 0 ? 'text-amber-800' : 'text-slate-500' }}">Stok Di Bawah Minimum</p>
            <p class="mt-2 text-3xl font-bold tabular-nums {{ $lowStockCount > 0 ? 'text-amber-700' : 'text-slate-900' }}">{{ number_format($lowStockCount) }}</p>
            <p class="mt-1 text-xs {{ $outOfStockCount > 0 ? 'text-red-700 font-semibold' : 'text-slate-500' }}">
                {{ $outOfStockCount > 0 ? $outOfStockCount . ' barang sudah habis (0)' : 'Perlu pengadaan ulang' }}
            </p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs reveal-item">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Masuk ({{ $monthLabel }})</p>
            <p class="mt-2 text-3xl font-bold text-emerald-700 tabular-nums">+{{ number_format($monthlyIn) }}</p>
            <p class="mt-1 text-xs text-slate-500">Unit masuk bulan ini</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-2xs reveal-item">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Keluar ({{ $monthLabel }})</p>
            <p class="mt-2 text-3xl font-bold text-slate-900 tabular-nums">-{{ number_format($monthlyOut) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ number_format($monthlyTxCount) }} transaksi tercatat</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <section class="lg:col-span-5 bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200/80 flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Peringatan Stok Minimum</h2>
                    <p class="text-xs text-slate-500">Barang dengan saldo di bawah batas minimum</p>
                </div>
                <a href="{{ route('items.index', ['status' => 'low']) }}" class="text-xs font-semibold text-teal-700 hover:text-teal-900">
                    Lihat semua
                </a>
            </div>

            @if ($lowStockItems->isEmpty())
                <div class="p-8 text-center">
                    <p class="text-sm font-semibold text-emerald-700">Semua stok berada di batas aman.</p>
                    <p class="mt-1 text-xs text-slate-500">Belum ada barang yang berada di bawah stok minimum.</p>
                </div>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($lowStockItems as $item)
                        <li class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/80">
                            <div class="min-w-0">
                                <a href="{{ route('items.show', $item) }}" class="text-sm font-semibold text-slate-900 hover:text-teal-700 truncate block">
                                    {{ $item->name }}
                                </a>
                                <p class="text-xs text-slate-500 font-mono">
                                    {{ $item->code }} · Min: <span class="tabular-nums">{{ $item->min_stock }}</span> {{ $item->unit }}
                                </p>
                            </div>
                            <div class="text-right shrink-0 flex items-center gap-2">
                                <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-semibold tabular-nums {{ $item->current_stock === 0 ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $item->current_stock }} {{ $item->unit }}
                                </span>
                                <a
                                    href="{{ route('stock-in.index', ['item_id' => $item->id]) }}"
                                    class="btn-interactive rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100"
                                >
                                    Restock
                                </a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="lg:col-span-7 bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200/80 flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Transaksi Terbaru</h2>
                    <p class="text-xs text-slate-500">Lengkap dengan tanggal dan nama petugas pencatat</p>
                </div>
                <a href="{{ route('transactions.index') }}" class="text-xs font-semibold text-teal-700 hover:text-teal-900">
                    Semua riwayat
                </a>
            </div>

            @if ($recentTransactions->isEmpty())
                <div class="p-8 text-center">
                    <p class="text-sm font-semibold text-slate-700">Belum ada transaksi stok.</p>
                    <p class="mt-1 text-xs text-slate-500">Mulai dengan mencatat Barang Masuk pertama.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <th class="px-4 py-2.5">Tanggal</th>
                                <th class="px-4 py-2.5">Barang</th>
                                <th class="px-4 py-2.5">Jenis</th>
                                <th class="px-4 py-2.5 text-right">Jumlah</th>
                                <th class="px-4 py-2.5">Petugas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($recentTransactions as $tx)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600 tabular-nums">
                                        {{ $tx->transaction_date->format('d/m/Y') }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('items.show', $tx->item_id) }}" class="font-medium text-slate-900 hover:text-teal-700">
                                            {{ $tx->item->name }}
                                        </a>
                                        <span class="block text-xs text-slate-500 truncate max-w-xs">{{ $tx->partyLabel() }}</span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold {{ $tx->direction === 'in' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-700' }}">
                                            {{ $tx->typeLabel() }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-right font-semibold tabular-nums {{ $tx->direction === 'in' ? 'text-emerald-700' : 'text-red-700' }}">
                                        {{ $tx->direction === 'in' ? '+' : '-' }}{{ number_format($tx->quantity) }} {{ $tx->item->unit }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600">
                                        {{ $tx->user?->name ?? '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
