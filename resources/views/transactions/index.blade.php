@extends('layouts.app')

@section('title', 'Riwayat & Koreksi Transaksi')
@section('page-title', 'Riwayat Transaksi Gudang')
@section('page-subtitle', 'Seluruh transaksi bersifat permanen dan tidak dapat diedit atau dihapus. Gunakan Koreksi untuk memperbaiki salah input.')

@section('content')
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-4 mb-5">
        <form method="GET" action="{{ route('transactions.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div class="lg:col-span-2">
                <label for="search" class="block text-xs font-medium text-slate-600 mb-1">Cari Kode / Supplier / Tujuan</label>
                <input
                    id="search"
                    name="search"
                    type="search"
                    value="{{ $filters['search'] }}"
                    placeholder="Kode transaksi, barang, catatan..."
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900"
                >
            </div>

            <div>
                <label for="item_id" class="block text-xs font-medium text-slate-600 mb-1">Barang</label>
                <select id="item_id" name="item_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                    <option value="">Semua Barang</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" @selected($filters['item_id'] === (string) $item->id)>{{ $item->code }} — {{ $item->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="type" class="block text-xs font-medium text-slate-600 mb-1">Jenis</label>
                <select id="type" name="type" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                    <option value="">Semua Jenis</option>
                    @foreach ($typeOptions as $key => $label)
                        <option value="{{ $key }}" @selected($filters['type'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="user_id" class="block text-xs font-medium text-slate-600 mb-1">Petugas</label>
                <select id="user_id" name="user_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                    <option value="">Semua Petugas</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected($filters['user_id'] === (string) $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="btn-interactive flex-1 rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Filter
                </button>
                <a href="{{ route('transactions.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            </div>

            <div class="sm:col-span-2 lg:col-span-3 grid grid-cols-2 gap-3">
                <div>
                    <label for="date_from" class="block text-xs font-medium text-slate-600 mb-1">Dari Tanggal</label>
                    <input id="date_from" name="date_from" type="date" value="{{ $filters['date_from'] }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums text-slate-900">
                </div>
                <div>
                    <label for="date_to" class="block text-xs font-medium text-slate-600 mb-1">Sampai Tanggal</label>
                    <input id="date_to" name="date_to" type="date" value="{{ $filters['date_to'] }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums text-slate-900">
                </div>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        @if ($transactions->isEmpty())
            <div class="p-10 text-center">
                <p class="text-sm font-semibold text-slate-800">Tidak ada transaksi yang sesuai filter.</p>
                <p class="mt-1 text-xs text-slate-500">Ubah filter di atas atau catat transaksi barang masuk/keluar baru.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Barang</th>
                            <th class="px-4 py-3">Jenis</th>
                            <th class="px-4 py-3">Keterangan / Pihak</th>
                            <th class="px-4 py-3 text-right">Jumlah</th>
                            <th class="px-4 py-3">Petugas</th>
                            <th class="px-4 py-3 text-right">Koreksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($transactions as $tx)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600 tabular-nums">
                                    {{ $tx->transaction_date->format('d/m/Y') }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap font-mono text-xs text-slate-700">
                                    {{ $tx->transaction_code }}
                                </td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('items.show', $tx->item_id) }}" class="font-semibold text-slate-900 hover:text-teal-700">
                                        {{ $tx->item->name }}
                                    </a>
                                    <span class="block font-mono text-[11px] text-slate-400">{{ $tx->item->code }}</span>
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
                                <td class="px-4 py-3 whitespace-nowrap text-right font-semibold tabular-nums {{ $tx->direction === 'in' ? 'text-emerald-700' : 'text-red-700' }}">
                                    {{ $tx->direction === 'in' ? '+' : '-' }}{{ number_format($tx->quantity) }} {{ $tx->item->unit }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600">
                                    {{ $tx->user?->name ?? '-' }}
                                    <span class="block text-[10px] text-slate-400 tabular-nums">{{ $tx->created_at->format('d/m H:i') }}</span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right">
                                    <a
                                        href="{{ route('transactions.correction.create', $tx) }}"
                                        class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                                    >
                                        Buat Koreksi
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-4 py-3 border-t border-slate-200/80">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
@endsection
