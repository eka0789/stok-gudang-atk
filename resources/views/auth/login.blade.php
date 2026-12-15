@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <div class="w-full max-w-md reveal-item">
        <div class="bg-white border border-slate-200/90 rounded-2xl shadow-sm p-6 sm:p-8">
            <div class="flex items-center gap-3 mb-6">
                <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-teal-700 text-white font-bold text-base shadow-xs">
                    SA
                </span>
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900">StokATK</h1>
                    <p class="text-xs text-slate-500">Sistem Catatan Stok Gudang Toko ATK</p>
                </div>
            </div>

            @include('components.flash-messages')

            <form method="POST" action="{{ route('login.submit') }}" data-prevent-double-submit class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 mb-1.5">Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="contoh: budi@tokoatk.id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600"
                    >
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1.5">Kata Sandi</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600"
                    >
                </div>

                <label class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                    <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-300 text-teal-700">
                    <span>Ingat saya di perangkat ini</span>
                </label>

                <button
                    type="submit"
                    data-loading-text="Memproses..."
                    class="btn-interactive w-full inline-flex items-center justify-center rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 shadow-xs"
                >
                    <span data-submit-label>Masuk ke Gudang</span>
                </button>
            </form>
        </div>

        <p class="mt-4 text-center text-xs text-slate-500">
            Setiap pencatatan stok otomatis mencatat nama petugas dan waktu input.
        </p>
    </div>
@endsection
