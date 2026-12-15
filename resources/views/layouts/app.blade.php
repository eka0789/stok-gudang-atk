<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — StokATK</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
    <script defer src="{{ asset('assets/app.js') }}"></script>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    @php
        $user = auth()->user();
        $navItems = [
            ['label' => 'Ringkasan Gudang', 'route' => 'dashboard', 'match' => 'dashboard', 'icon' => 'home'],
            ['label' => 'Master Barang ATK', 'route' => 'items.index', 'match' => 'items.*', 'icon' => 'box'],
            ['label' => 'Barang Masuk', 'route' => 'stock-in.index', 'match' => 'stock-in.*', 'icon' => 'arrow-down'],
            ['label' => 'Barang Keluar', 'route' => 'stock-out.index', 'match' => 'stock-out.*', 'icon' => 'arrow-up'],
            ['label' => 'Riwayat & Koreksi', 'route' => 'transactions.index', 'match' => 'transactions.*', 'icon' => 'history'],
            ['label' => 'Stock Opname', 'route' => 'stock-opname.index', 'match' => 'stock-opname.*', 'icon' => 'clipboard'],
            ['label' => 'Rekap Bulanan', 'route' => 'reports.monthly-recap', 'match' => 'reports.*', 'icon' => 'chart'],
        ];
    @endphp

    <div class="min-h-screen flex">
        <div
            data-sidebar-backdrop
            class="fixed inset-0 z-30 hidden bg-slate-900/40 backdrop-blur-[1px] lg:hidden no-print"
            aria-hidden="true"
        ></div>

        <aside
            data-sidebar-drawer
            class="fixed inset-y-0 left-0 z-40 w-68 -translate-x-full bg-white border-r border-slate-200/80 transition-transform duration-200 ease-out lg:translate-x-0 lg:static lg:flex lg:flex-col no-print"
            aria-label="Navigasi Utama"
        >
            <div class="h-16 px-5 flex items-center justify-between border-b border-slate-200/80">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-teal-700 text-white font-bold text-sm shadow-xs">
                        SA
                    </span>
                    <div>
                        <span class="block text-sm font-bold tracking-tight text-slate-900">StokATK</span>
                        <span class="block text-[11px] font-medium text-slate-500">Gudang Toko ATK</span>
                    </div>
                </a>
                <button
                    type="button"
                    data-sidebar-close
                    class="lg:hidden inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                    aria-label="Tutup menu"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
                <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Operasional Gudang</p>
                @foreach ($navItems as $nav)
                    @php $active = request()->routeIs($nav['match']); @endphp
                    <a
                        href="{{ route($nav['route']) }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ $active ? 'bg-teal-50 text-teal-800 border border-teal-200/70' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-transparent' }}"
                    >
                        @switch($nav['icon'])
                            @case('home')
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5.5v-6h-5v6H4a1 1 0 01-1-1v-9.5z"/></svg>
                                @break
                            @case('box')
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/><path stroke-linecap="round" stroke-linejoin="round" d="M3.27 6.96L12 12.01l8.73-5.05M12 22.08V12"/></svg>
                                @break
                            @case('arrow-down')
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0l-4-4m4 4l4-4M4 20h16"/></svg>
                                @break
                            @case('arrow-up')
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0l-4 4m4-4l4 4M4 20h16"/></svg>
                                @break
                            @case('history')
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-3.3-6.95M3 4v5h5"/></svg>
                                @break
                            @case('clipboard')
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                                @break
                            @case('chart')
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-6m4 6V7m4 10v-4M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                @break
                        @endswitch
                        <span>{{ $nav['label'] }}</span>
                    </a>
                @endforeach

                @if ($user?->isOwner())
                    <p class="px-3 pt-5 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Pemilik Toko</p>
                    <a
                        href="{{ route('users.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('users.*') ? 'bg-teal-50 text-teal-800 border border-teal-200/70' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-transparent' }}"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-5-3.87M9 20H4v-2a4 4 0 015-3.87m6-4.13a4 4 0 11-8 0 4 4 0 018 0zm6 3a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Akun Petugas</span>
                    </a>
                    <a
                        href="{{ route('audit-logs.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('audit-logs.*') ? 'bg-teal-50 text-teal-800 border border-teal-200/70' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-transparent' }}"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 11c0 1.657-1.343 3-3 3s-3-1.343-3-3 1.343-3 3-3 3 1.343 3 3zm0 0v5m6-5h.01M18 16h.01M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>Log Aktivitas</span>
                    </a>
                @endif
            </nav>

            <div class="p-4 border-t border-slate-200/80 bg-slate-50/70">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-slate-900 truncate">{{ $user?->name }}</p>
                        <p class="text-xs text-slate-500 truncate">{{ $user?->roleLabel() }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="btn-interactive inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100"
                        >
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="flex-1 min-w-0 flex flex-col">
            <header class="sticky top-0 z-20 h-16 bg-white/95 backdrop-blur border-b border-slate-200/80 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4 no-print">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        data-sidebar-open
                        aria-expanded="false"
                        aria-label="Buka menu navigasi"
                        class="lg:hidden inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-100"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg font-bold text-slate-900 truncate">@yield('page-title', 'Ringkasan Gudang')</h1>
                        @hasSection('page-subtitle')
                            <p class="text-xs text-slate-500 truncate hidden sm:block">@yield('page-subtitle')</p>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <a
                        href="{{ route('stock-in.index') }}"
                        class="btn-interactive hidden sm:inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        + Barang Masuk
                    </a>
                    <a
                        href="{{ route('stock-out.index') }}"
                        class="btn-interactive inline-flex items-center gap-1.5 rounded-lg bg-teal-700 px-3 py-2 text-xs font-semibold text-white hover:bg-teal-800 shadow-xs"
                    >
                        - Barang Keluar
                    </a>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto print-full">
                @include('components.flash-messages')
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
