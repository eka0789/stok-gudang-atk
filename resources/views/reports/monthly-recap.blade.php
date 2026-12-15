@extends('layouts.app')

@section('title', 'Rekap Bulanan Stok')
@section('page-title', 'Rekap Stok Bulanan')
@section('page-subtitle', 'Saldo Awal sebuah bulan selalu sama dengan Saldo Akhir bulan sebelumnya.')

@section('content')
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-4 mb-5 no-print">
        <form method="GET" action="{{ route('reports.monthly-recap') }}" class="flex flex-col md:flex-row md:items-end justify-between gap-3">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 flex-1">
                <div>
                    <label for="month" class="block text-xs font-medium text-slate-600 mb-1">Bulan</label>
                    <select id="month" name="month" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                        @foreach ($months as $num => $name)
                            <option value="{{ $num }}" @selected($recap['month'] === $num)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="year" class="block text-xs font-medium text-slate-600 mb-1">Tahun</label>
                    <select id="year" name="year" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm tabular-nums text-slate-900">
                        @foreach ($years as $y)
                            <option value="{{ $y }}" @selected($recap['year'] === $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="search" class="block text-xs font-medium text-slate-600 mb-1">Cari Barang</label>
                    <input
                        id="search"
                        name="search"
                        type="search"
                        value="{{ $search }}"
                        placeholder="Kode atau nama barang..."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900"
                    >
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="submit" class="btn-interactive rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Tampilkan
                </button>
                <a
                    href="{{ route('reports.monthly-recap.csv', ['year' => $recap['year'], 'month' => $recap['month'], 'search' => $search]) }}"
                    class="btn-interactive rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800 shadow-xs"
                >
                    Unduh CSV (Excel)
                </a>
                <button
                    type="button"
                    data-print-button
                    class="btn-interactive rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    Cetak
                </button>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Rekap Stok Periode {{ $recap['month_label'] }}</h2>
                <p class="text-xs text-slate-500 tabular-nums">
                    Periode: {{ \Carbon\Carbon::parse($recap['start_date'])->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($recap['end_date'])->format('d/m/Y') }}
                </p>
            </div>
            <span class="text-xs text-slate-500">
                Rumus: <span class="font-mono text-slate-700">Saldo Akhir = Saldo Awal + Masuk − Keluar</span>
            </span>
        </div>

        @if (empty($recap['rows']))
            <div class="p-10 text-center">
                <p class="text-sm font-semibold text-slate-800">Tidak ada data barang untuk periode ini.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Nama Barang</th>
                            <th class="px-4 py-3">Satuan</th>
                            <th class="px-4 py-3 text-right">Saldo Awal</th>
                            <th class="px-4 py-3 text-right">Total Masuk</th>
                            <th class="px-4 py-3 text-right">Total Keluar</th>
                            <th class="px-4 py-3 text-right">Saldo Akhir</th>
                            <th class="px-4 py-3 text-right">Min.</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($recap['rows'] as $row)
                            @php
                                $isLow = $row['is_active'] && $row['closing_balance'] < $row['min_stock'];
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 whitespace-nowrap font-mono text-xs text-slate-700">{{ $row['code'] }}</td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('items.show', $row['id']) }}" class="font-semibold text-slate-900 hover:text-teal-700">
                                        {{ $row['name'] }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $row['unit'] }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-right tabular-nums text-slate-700">
                                    {{ number_format($row['opening_balance']) }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right font-semibold tabular-nums text-emerald-700">
                                    {{ $row['total_in'] > 0 ? '+' . number_format($row['total_in']) : '0' }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right font-semibold tabular-nums text-red-700">
                                    {{ $row['total_out'] > 0 ? '-' . number_format($row['total_out']) : '0' }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right font-bold tabular-nums {{ $isLow ? 'text-amber-700' : 'text-slate-900' }}">
                                    {{ number_format($row['closing_balance']) }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right text-xs tabular-nums text-slate-500">
                                    {{ number_format($row['min_stock']) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-slate-200 bg-slate-50 font-bold text-slate-900">
                            <td colspan="3" class="px-4 py-3 text-xs uppercase tracking-wider text-slate-600">Total Keseluruhan Unit</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format($recap['totals']['opening_balance']) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-emerald-700">+{{ number_format($recap['totals']['total_in']) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-red-700">-{{ number_format($recap['totals']['total_out']) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format($recap['totals']['closing_balance']) }}</td>
                            <td class="px-4 py-3"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
@endsection
