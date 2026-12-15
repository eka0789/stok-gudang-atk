@extends('layouts.app')

@section('title', 'Master Barang ATK')
@section('page-title', 'Master Barang ATK')
@section('page-subtitle', 'Daftar barang gudang, stok saat ini, batas stok minimum, dan kartu stok per barang.')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a
                href="{{ route('items.index') }}"
                class="rounded-lg px-3 py-1.5 font-semibold {{ ($filters['status'] ?? '') === '' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' }}"
            >
                Semua ({{ number_format($summary['total_active']) }})
            </a>
            <a
                href="{{ route('items.index', ['status' => 'low', 'search' => $filters['search'] ?? '']) }}"
                class="rounded-lg px-3 py-1.5 font-semibold {{ ($filters['status'] ?? '') === 'low' ? 'bg-amber-600 text-white' : 'bg-white border border-slate-200 text-amber-800 hover:bg-amber-50' }}"
            >
                Di Bawah Minimum ({{ number_format($summary['low_stock']) }})
            </a>
            <a
                href="{{ route('items.index', ['status' => 'out', 'search' => $filters['search'] ?? '']) }}"
                class="rounded-lg px-3 py-1.5 font-semibold {{ ($filters['status'] ?? '') === 'out' ? 'bg-red-700 text-white' : 'bg-white border border-slate-200 text-red-700 hover:bg-red-50' }}"
            >
                Habis ({{ number_format($summary['out_of_stock']) }})
            </a>
            <a
                href="{{ route('items.index', ['status' => 'inactive', 'search' => $filters['search'] ?? '']) }}"
                class="rounded-lg px-3 py-1.5 font-semibold {{ ($filters['status'] ?? '') === 'inactive' ? 'bg-slate-700 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' }}"
            >
                Nonaktif
            </a>
        </div>

        <a
            href="{{ route('items.create') }}"
            class="btn-interactive inline-flex items-center justify-center gap-2 rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800 shadow-xs"
        >
            + Tambah Barang Baru
        </a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-200/80 bg-slate-50/50">
            <form method="GET" action="{{ route('items.index') }}" class="flex flex-col sm:flex-row gap-2.5">
                @if (!empty($filters['status']))
                    <input type="hidden" name="status" value="{{ $filters['status'] }}">
                @endif
                <div class="flex-1">
                    <label for="search" class="sr-only">Cari kode atau nama barang</label>
                    <input
                        id="search"
                        name="search"
                        type="search"
                        value="{{ $filters['search'] ?? '' }}"
                        placeholder="Cari kode barang (mis. ATK-001) atau nama barang..."
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400"
                    >
                </div>
                <button
                    type="submit"
                    class="btn-interactive rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100"
                >
                    Cari
                </button>
                @if (!empty($filters['search']) || !empty($filters['status']))
                    <a
                        href="{{ route('items.index') }}"
                        class="inline-flex items-center justify-center rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:text-slate-900"
                    >
                        Reset
                    </a>
                @endif
            </form>
        </div>

        @if ($items->isEmpty())
            <div class="p-10 text-center">
                <p class="text-sm font-semibold text-slate-800">Tidak ada barang yang cocok.</p>
                <p class="mt-1 text-xs text-slate-500">Coba ubah kata kunci pencarian atau tambahkan barang baru.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Nama Barang</th>
                            <th class="px-4 py-3">Satuan</th>
                            <th class="px-4 py-3 text-right">Stok Saat Ini</th>
                            <th class="px-4 py-3 text-right">Stok Minimum</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($items as $item)
                            @php
                                $status = $item->stockStatus();
                                $rowBg = !$item->is_active ? 'bg-slate-50/70 opacity-75' : ($status === 'out_of_stock' ? 'bg-red-50/30' : ($status === 'low_stock' ? 'bg-amber-50/30' : ''));
                            @endphp
                            <tr class="{{ $rowBg }} hover:bg-slate-50">
                                <td class="px-4 py-3 whitespace-nowrap font-mono text-xs font-semibold text-slate-700">
                                    {{ $item->code }}
                                </td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('items.show', $item) }}" class="font-semibold text-slate-900 hover:text-teal-700">
                                        {{ $item->name }}
                                    </a>
                                    @if (!$item->is_active)
                                        <span class="ml-1.5 inline-flex items-center rounded bg-slate-200 px-1.5 py-0.5 text-[10px] font-semibold text-slate-700">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $item->unit }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-right font-bold tabular-nums {{ $status === 'out_of_stock' ? 'text-red-700' : ($status === 'low_stock' ? 'text-amber-700' : 'text-slate-900') }}">
                                    {{ number_format($item->current_stock) }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right text-slate-600 tabular-nums">
                                    {{ number_format($item->min_stock) }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($status === 'out_of_stock')
                                        <span class="inline-flex items-center rounded-md bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-800">Habis</span>
                                    @elseif ($status === 'low_stock')
                                        <span class="inline-flex items-center rounded-md bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">Di Bawah Minimum</span>
                                    @else
                                        <span class="inline-flex items-center rounded-md bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800">Aman</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a
                                            href="{{ route('items.show', $item) }}"
                                            class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                                        >
                                            Kartu Stok
                                        </a>
                                        <a
                                            href="{{ route('items.edit', $item) }}"
                                            class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-slate-100"
                                        >
                                            Ubah
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-4 py-3 border-t border-slate-200/80">
                {{ $items->links() }}
            </div>
        @endif
    </div>
@endsection
