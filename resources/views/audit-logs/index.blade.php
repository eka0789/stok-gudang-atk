@extends('layouts.app')

@section('title', 'Log Aktivitas')
@section('page-title', 'Log Aktivitas Sistem')
@section('page-subtitle', 'Catatan jejak aktivitas seluruh pengguna (bersifat permanen dan hanya dapat dilihat oleh Pemilik Toko).')

@section('content')
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-4 mb-5">
        <form method="GET" action="{{ route('audit-logs.index') }}" class="flex flex-col sm:flex-row items-end gap-3">
            <div class="flex-1 w-full">
                <label for="user_id" class="block text-xs font-medium text-slate-600 mb-1">Pengguna</label>
                <select id="user_id" name="user_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                    <option value="">Semua Pengguna</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected($filters['user_id'] === (string) $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex-1 w-full">
                <label for="action" class="block text-xs font-medium text-slate-600 mb-1">Aktivitas</label>
                <select id="action" name="action" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                    <option value="">Semua Aktivitas</option>
                    @foreach ($actions as $key => $label)
                        <option value="{{ $key }}" @selected($filters['action'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn-interactive rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Filter
                </button>
                <a href="{{ route('audit-logs.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
        @if ($logs->isEmpty())
            <div class="p-10 text-center">
                <p class="text-sm font-semibold text-slate-700">Belum ada log aktivitas yang tercatat.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-3">Waktu</th>
                            <th class="px-4 py-3">Pengguna</th>
                            <th class="px-4 py-3">Aktivitas</th>
                            <th class="px-4 py-3">Ringkasan</th>
                            <th class="px-4 py-3">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($logs as $log)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600 tabular-nums">
                                    {{ $log->created_at->format('d/m/Y H:i:s') }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-xs font-semibold text-slate-800">
                                    {{ $log->user?->name ?? 'Sistem / Tamu' }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                                        {{ $log->actionLabel() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700">{{ $log->summary }}</td>
                                <td class="px-4 py-3 whitespace-nowrap font-mono text-xs text-slate-400">{{ $log->ip_address ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-3 border-t border-slate-200/80">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
@endsection
