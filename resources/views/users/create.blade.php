@extends('layouts.app')

@section('title', 'Tambah Akun Petugas')
@section('page-title', 'Tambah Akun Pengguna Baru')
@section('page-subtitle', 'Buat akun pribadi untuk petugas gudang baru.')

@section('content')
    <div class="max-w-xl">
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-6">
            <form method="POST" action="{{ route('users.store') }}" data-prevent-double-submit class="space-y-4">
                @csrf

                <div>
                    <label for="name" class="block text-sm font-medium text-slate-700 mb-1.5">Nama Lengkap *</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 mb-1.5">Email *</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                </div>

                <div>
                    <label for="role" class="block text-sm font-medium text-slate-700 mb-1.5">Peran *</label>
                    <select id="role" name="role" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                        <option value="staff" @selected(old('role', 'staff') === 'staff')>Petugas Gudang</option>
                        <option value="owner" @selected(old('role') === 'owner')>Pemilik Toko</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-700 mb-1.5">Kata Sandi *</label>
                        <input id="password" name="password" type="password" required minlength="8" class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1.5">Ulangi Kata Sandi *</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900">
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-200 flex items-center gap-3">
                    <button type="submit" data-loading-text="Menyimpan..." class="btn-interactive rounded-lg bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 shadow-xs">
                        <span data-submit-label>Buat Akun</span>
                    </button>
                    <a href="{{ route('users.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection
