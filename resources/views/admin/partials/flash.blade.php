@if (session('status'))
    <div class="admin-alert rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 shadow-[0_12px_28px_rgba(16,185,129,0.10)]" role="status" data-auto-toast>
        <div class="flex items-start gap-3">
            <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-emerald-500 text-xs font-bold text-white">OK</span>
            <span class="pt-1">{{ session('status') }}</span>
        </div>
    </div>
@endif

@if (session('error'))
    <div class="admin-alert rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800 shadow-[0_12px_28px_rgba(220,38,38,0.10)]" role="alert">
        <div class="flex items-start gap-3">
            <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-red-500 text-xs font-bold text-white">!</span>
            <span class="pt-1">{{ session('error') }}</span>
        </div>
    </div>
@endif
