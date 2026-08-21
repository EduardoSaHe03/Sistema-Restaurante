@php
    $currentTeam = request()->route('current_team');
@endphp

<aside class="rounded-lg border border-[#d9e5f3] bg-white p-4 shadow-[0_14px_34px_rgba(16,38,74,0.08)]">
    <div class="mb-4">
        <div class="text-xs font-black uppercase tracking-wide text-[#7b8cab]">Administracion</div>
        <div class="text-lg font-black text-[#10264a]">Restaurante Restaurante Demo</div>
    </div>

    <nav class="grid gap-1">
        <a
            href="{{ route('admin.index', ['current_team' => $currentTeam]) }}"
            class="rounded-lg px-3 py-2 text-sm font-black {{ request()->routeIs('admin.index') ? 'bg-[#10264a] text-white' : 'text-[#31527f] hover:bg-[#eef5ff]' }}"
        >
            Dashboard
        </a>

        @foreach ($resources as $navResource)
            <a
                href="{{ route('admin.crud.index', ['current_team' => $currentTeam, 'resource' => $navResource['slug']]) }}"
                class="rounded-lg px-3 py-2 text-sm font-black {{ request()->route('resource') === $navResource['slug'] ? 'bg-[#10264a] text-white' : 'text-[#31527f] hover:bg-[#eef5ff]' }}"
            >
                {{ $navResource['title'] }}
            </a>
        @endforeach
    </nav>
</aside>
