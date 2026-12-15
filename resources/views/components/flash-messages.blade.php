@if (session('status'))
    <div
        data-alert-box
        role="status"
        aria-live="polite"
        class="mb-5 flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 no-print"
    >
        <div class="flex items-start gap-2.5">
            <svg class="w-5 h-5 text-emerald-700 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            <p class="font-medium">{{ session('status') }}</p>
        </div>
        <button type="button" data-dismiss-alert class="text-emerald-700 hover:text-emerald-950 text-xs font-semibold px-1.5 py-0.5 rounded" aria-label="Tutup pemberitahuan">
            Tutup
        </button>
    </div>
@endif

@if ($errors->any())
    <div
        data-alert-box
        role="alert"
        aria-live="assertive"
        class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900 no-print"
    >
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-start gap-2.5">
                <svg class="w-5 h-5 text-red-700 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                <div>
                    <p class="font-semibold">Mohon periksa kembali data berikut:</p>
                    <ul class="mt-1 list-disc list-inside space-y-0.5 text-red-800">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <button type="button" data-dismiss-alert class="text-red-700 hover:text-red-950 text-xs font-semibold px-1.5 py-0.5 rounded shrink-0" aria-label="Tutup peringatan">
                Tutup
            </button>
        </div>
    </div>
@endif
