@extends('layouts.app')

@section('title', 'Ubah Data Barang')
@section('page-title', 'Ubah Data Barang: ' . $item->name)
@section('page-subtitle', 'Untuk menjaga keakuratan saldo, jumlah stok tidak diubah di sini melainkan lewat Barang Masuk, Keluar, atau Stock Opname.')

@section('content')
    <div class="max-w-2xl space-y-5">
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-6">
            <form method="POST" action="{{ route('items.update', $item) }}" data-prevent-double-submit class="space-y-5">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="code" class="block text-sm font-medium text-slate-700 mb-1.5">Kode Barang (Unik) *</label>
                        <input
                            id="code"
                            name="code"
                            type="text"
                            value="{{ old('code', $item->code) }}"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono uppercase text-slate-900"
                        >
                    </div>

                    <div>
                        <label for="unit" class="block text-sm font-medium text-slate-700 mb-1.5">Satuan *</label>
                        <input
                            id="unit"
                            name="unit"
                            type="text"
                            list="common-units"
                            value="{{ old('unit', $item->unit) }}"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900"
                        >
                        <datalist id="common-units">
                            @foreach ($commonUnits as $unit)
                                <option value="{{ $unit }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                </div>

                <div>
                    <label for="name" class="block text-sm font-medium text-slate-700 mb-1.5">Nama Barang *</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name', $item->name) }}"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900"
                    >
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="min_stock" class="block text-sm font-medium text-slate-700 mb-1.5">Stok Minimum *</label>
                        <input
                            id="min_stock"
                            name="min_stock"
                            type="number"
                            min="0"
                            step="1"
                            value="{{ old('min_stock', $item->min_stock) }}"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm tabular-nums text-slate-900"
                        >
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Saldo Saat Ini (Otomatis)</label>
                        <div class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm font-semibold tabular-nums text-slate-700">
                            {{ number_format($item->current_stock) }} {{ $item->unit }}
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-200 flex items-center gap-3">
                    <button
                        type="submit"
                        data-loading-text="Menyimpan..."
                        class="btn-interactive rounded-lg bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 shadow-xs"
                    >
                        <span data-submit-label>Simpan Perubahan</span>
                    </button>
                    <a
                        href="{{ route('items.show', $item) }}"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Kembali ke Kartu Stok
                    </a>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-5 flex items-center justify-between gap-4">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Status Barang</h2>
                <p class="text-xs text-slate-500">
                    Barang yang tidak dijual lagi sebaiknya dinonaktifkan agar riwayat transaksinya tetap terjaga.
                </p>
            </div>
            <form method="POST" action="{{ route('items.toggle-active', $item) }}">
                @csrf
                @method('PATCH')
                <button
                    type="submit"
                    class="btn-interactive rounded-lg border px-3.5 py-2 text-xs font-semibold {{ $item->is_active ? 'border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' }}"
                >
                    {{ $item->is_active ? 'Nonaktifkan Barang' : 'Aktifkan Kembali' }}
                </button>
            </form>
        </div>
    </div>
@endsection
