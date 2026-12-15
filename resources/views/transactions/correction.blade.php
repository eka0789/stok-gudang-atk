@extends('layouts.app')

@section('title', 'Koreksi Transaksi ' . $transaction->transaction_code)
@section('page-title', 'Buat Transaksi Koreksi')
@section('page-subtitle', 'Transaksi asli tetap tersimpan sebagai jejak audit. Koreksi akan mencatat baris mutasi baru yang terhubung ke transaksi ini.')

@section('content')
    <div class="max-w-3xl space-y-6">
        <div class="bg-slate-900 text-white rounded-xl p-5 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <span class="font-mono text-xs bg-white/15 px-2.5 py-1 rounded">{{ $transaction->transaction_code }}</span>
                <span class="text-xs text-slate-300 tabular-nums">Tanggal transaksi: {{ $transaction->transaction_date->format('d/m/Y') }}</span>
            </div>
            <h2 class="text-lg font-bold">{{ $transaction->item->name }} ({{ $transaction->item->code }})</h2>
            <div class="mt-2 grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs text-slate-300">
                <div>
                    <span class="block text-slate-400">Jenis Asal</span>
                    <span class="font-semibold text-white">{{ $transaction->typeLabel() }}</span>
                </div>
                <div>
                    <span class="block text-slate-400">Jumlah Asal</span>
                    <span class="font-semibold text-white tabular-nums">
                        {{ $transaction->direction === 'in' ? '+' : '-' }}{{ number_format($transaction->quantity) }} {{ $transaction->item->unit }}
                    </span>
                </div>
                <div>
                    <span class="block text-slate-400">Saldo Saat Ini</span>
                    <span class="font-semibold text-teal-300 tabular-nums">{{ number_format($transaction->item->current_stock) }} {{ $transaction->item->unit }}</span>
                </div>
                <div>
                    <span class="block text-slate-400">Dicatat Oleh</span>
                    <span class="font-semibold text-white">{{ $transaction->user?->name ?? '-' }}</span>
                </div>
            </div>
            @if ($transaction->notes)
                <p class="mt-3 text-xs text-slate-300 border-t border-white/10 pt-2.5">Catatan asal: {{ $transaction->notes }}</p>
            @endif
        </div>

        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-6">
            <h3 class="text-base font-bold text-slate-900 mb-1">Formulir Koreksi Baru</h3>
            <p class="text-xs text-slate-500 mb-5">
                Contoh: jika seharusnya masuk 10 tapi terinput 15, pilih <strong>Koreksi Pengurangan (-)</strong> sejumlah <strong>5</strong>.
            </p>

            <form method="POST" action="{{ route('transactions.correction.store') }}" data-prevent-double-submit class="space-y-4">
                @csrf
                <input type="hidden" name="reference_transaction_id" value="{{ $transaction->id }}">
                <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="direction" class="block text-sm font-medium text-slate-700 mb-1.5">Arah Koreksi *</label>
                        <select id="direction" name="direction" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                            <option value="in" @selected(old('direction') === 'in')>Koreksi Penambahan (+ Masuk)</option>
                            <option value="out" @selected(old('direction') === 'out')>Koreksi Pengurangan (- Keluar)</option>
                        </select>
                    </div>

                    <div>
                        <label for="quantity" class="block text-sm font-medium text-slate-700 mb-1.5">Selisih Jumlah ({{ $transaction->item->unit }}) *</label>
                        <input
                            id="quantity"
                            name="quantity"
                            type="number"
                            min="1"
                            step="1"
                            value="{{ old('quantity') }}"
                            required
                            placeholder="Contoh: 5"
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm tabular-nums text-slate-900"
                        >
                    </div>
                </div>

                <div class="max-w-xs">
                    <label for="transaction_date" class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Koreksi *</label>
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
                    <label for="notes" class="block text-sm font-medium text-slate-700 mb-1.5">Alasan Koreksi *</label>
                    <textarea
                        id="notes"
                        name="notes"
                        rows="3"
                        required
                        placeholder="Jelaskan alasan koreksi (wajib minimal 5 karakter), misal: Salah ketik angka nota supplier dari 15 menjadi 10"
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400"
                    >{{ old('notes') }}</textarea>
                </div>

                <div class="pt-3 border-t border-slate-200 flex items-center gap-3">
                    <button
                        type="submit"
                        data-loading-text="Menyimpan..."
                        class="btn-interactive rounded-lg bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 shadow-xs"
                    >
                        <span data-submit-label>Simpan Transaksi Koreksi</span>
                    </button>
                    <a
                        href="{{ route('items.show', $transaction->item_id) }}"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Batal
                    </a>
                </div>
            </form>
        </div>

        @if ($transaction->corrections->isNotEmpty())
            <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-5">
                <h3 class="text-sm font-bold text-slate-900 mb-3">Riwayat Koreksi Sebelumnya untuk Transaksi Ini</h3>
                <ul class="space-y-2.5 text-sm">
                    @foreach ($transaction->corrections as $corr)
                        <li class="flex items-start justify-between gap-3 rounded-lg bg-slate-50 p-3 border border-slate-200/70">
                            <div>
                                <p class="font-semibold text-slate-800">
                                    {{ $corr->transaction_code }} — {{ $corr->typeLabel() }}
                                    ({{ $corr->direction === 'in' ? '+' : '-' }}{{ $corr->quantity }} {{ $transaction->item->unit }})
                                </p>
                                <p class="text-xs text-slate-600 mt-0.5">{{ $corr->notes }}</p>
                            </div>
                            <span class="text-xs text-slate-500 whitespace-nowrap tabular-nums">
                                {{ $corr->transaction_date->format('d/m/Y') }} · {{ $corr->user?->name ?? '-' }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endsection
