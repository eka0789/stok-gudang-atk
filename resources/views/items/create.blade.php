@extends('layouts.app')

@section('title', 'Tambah Barang Baru')
@section('page-title', 'Tambah Barang ATK Baru')
@section('page-subtitle', 'Saldo awal dimulai dari 0. Setelah barang dibuat, catat stok awal melalui menu Barang Masuk.')

@section('content')
    <div class="max-w-2xl">
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-6">
            <form method="POST" action="{{ route('items.store') }}" data-prevent-double-submit class="space-y-5">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="code" class="block text-sm font-medium text-slate-700 mb-1.5">Kode Barang (Unik) *</label>
                        <input
                            id="code"
                            name="code"
                            type="text"
                            value="{{ old('code') }}"
                            required
                            placeholder="Contoh: ATK-013"
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono uppercase text-slate-900 placeholder:text-slate-400"
                        >
                        <p class="mt-1 text-xs text-slate-500">Huruf besar, angka, atau tanda hubung (-).</p>
                    </div>

                    <div>
                        <label for="unit" class="block text-sm font-medium text-slate-700 mb-1.5">Satuan *</label>
                        <input
                            id="unit"
                            name="unit"
                            type="text"
                            list="common-units"
                            value="{{ old('unit') }}"
                            required
                            placeholder="Contoh: rim, pcs, box"
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400"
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
                        value="{{ old('name') }}"
                        required
                        placeholder="Contoh: Penggaris Besi 30cm Butterfly"
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400"
                    >
                </div>

                <div class="max-w-xs">
                    <label for="min_stock" class="block text-sm font-medium text-slate-700 mb-1.5">Stok Minimum *</label>
                    <input
                        id="min_stock"
                        name="min_stock"
                        type="number"
                        min="0"
                        step="1"
                        value="{{ old('min_stock', 10) }}"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm tabular-nums text-slate-900"
                    >
                    <p class="mt-1 text-xs text-slate-500">Sistem memberi peringatan jika saldo di bawah angka ini.</p>
                </div>

                <div class="pt-3 border-t border-slate-200 flex items-center gap-3">
                    <button
                        type="submit"
                        data-loading-text="Menyimpan..."
                        class="btn-interactive rounded-lg bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 shadow-xs"
                    >
                        <span data-submit-label>Simpan Barang</span>
                    </button>
                    <a
                        href="{{ route('items.index') }}"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection
