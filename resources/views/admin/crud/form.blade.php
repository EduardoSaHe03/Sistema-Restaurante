<x-layouts::app :title="$config['title']">
    @php
        $currentTeam = request()->route('current_team');
        $isEditing = filled($item);
        $hasFiles = collect($config['fields'])->contains(fn ($meta) => ($meta['type'] ?? null) === 'file');
    @endphp

    <div class="ux-operations min-h-screen bg-[#eef4fb] px-3 py-4 text-[#10264a] lg:px-6">
        <main class="mx-auto max-w-5xl space-y-4">
            @include('admin.partials.flash')

            <section class="admin-fade-up ui-panel p-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <nav class="mb-2 text-sm font-medium text-[#60716D]" aria-label="Breadcrumb">
                            <a href="{{ route('admin.index', ['current_team' => $currentTeam]) }}" class="text-[#154a9a]">Inicio</a>
                            <span class="mx-1">/</span>
                            <a href="{{ route('admin.crud.index', ['current_team' => $currentTeam, 'resource' => $resource]) }}" class="text-[#154a9a]">{{ $config['title'] }}</a>
                            <span class="mx-1">/</span>
                            <span>{{ $isEditing ? 'Editar' : 'Nuevo' }}</span>
                        </nav>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="ui-badge status-warning">{{ $isEditing ? 'Editar' : 'Nuevo' }}</span>
                            <span class="ui-badge status-info">{{ $config['title'] }}</span>
                        </div>
                        <h1 class="ui-title mt-3 text-3xl">{{ $config['singular'] }}</h1>
                        <p class="ui-subtle mt-1 text-sm">
                            {{ $isEditing ? 'Actualiza la informacion del registro seleccionado.' : 'Captura la informacion para crear un nuevo registro.' }}
                        </p>
                    </div>

                    <a
                        href="{{ route('admin.crud.index', ['current_team' => $currentTeam, 'resource' => $resource]) }}"
                        class="ui-btn ui-btn-secondary"
                    >
                        Volver
                    </a>
                </div>
            </section>

            <form
                method="POST"
                @if ($hasFiles) enctype="multipart/form-data" @endif
                action="{{ $isEditing
                    ? route('admin.crud.update', ['current_team' => $currentTeam, 'resource' => $resource, 'id' => $item->id])
                    : route('admin.crud.store', ['current_team' => $currentTeam, 'resource' => $resource]) }}"
                class="admin-card-motion admin-fade-up ui-panel overflow-hidden"
                style="animation-delay: 90ms"
            >
                @csrf
                @if ($isEditing)
                    @method('PUT')
                @endif

                <div class="border-b border-[#e5eef8] bg-[#f8fbff] px-4 py-3">
                    <h2 class="text-sm font-bold uppercase text-[#31527f]">Informacion principal</h2>
                    <p class="mt-0.5 text-sm font-medium text-[#7b8cab]">Los campos se guardan directamente en el modulo correspondiente.</p>
                </div>

                <div class="grid gap-4 p-4 md:grid-cols-2">
                    @foreach ($config['fields'] as $field => $meta)
                        @php
                            $relation = $meta['relation'] ?? null;
                            $rawValue = $relation ? data_get($item, "{$relation}.{$field}") : data_get($item, $field);
                            $defaultValue = $isEditing ? null : ($meta['default'] ?? null);
                            $value = old($field, $rawValue ?? $defaultValue);
                            $displayValue = is_array($value)
                                ? json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                                : $value;
                            $type = $meta['type'] ?? 'text';
                            $wide = in_array($type, ['textarea', 'json', 'file', 'checkboxes'], true);
                            $checkedValues = [];

                            if ($type === 'checkboxes') {
                                $syncRelation = $meta['sync_relation'] ?? null;
                                $checkedValues = collect(old($field, $syncRelation && $item ? $item->{$syncRelation}->pluck('id')->all() : []))
                                    ->map(fn ($selected) => (string) $selected)
                                    ->all();
                            }
                        @endphp

                        <label class="{{ $wide ? 'md:col-span-2' : '' }} grid gap-2 text-sm font-bold text-[#31527f]">
                            <span>{{ $meta['label'] }}{{ ($meta['required'] ?? false) ? ' *' : '' }}</span>

                            @if (in_array($type, ['textarea', 'json'], true))
                                <textarea
                                    name="{{ $field }}"
                                    rows="{{ $type === 'json' ? 8 : 4 }}"
                                    class="rounded-lg border border-[#cfe0f4] bg-white px-3 py-2 text-sm font-semibold text-[#10264a] outline-none transition focus:border-[#154a9a] focus:ring-4 focus:ring-[#154a9a]/10"
                                >{{ $displayValue }}</textarea>
                                @if ($type === 'json')
                                    <span class="text-xs font-bold text-[#7b8cab]">Formato JSON. Ejemplo: {"cocina":"EPSON-TM","barra":"EPSON-BAR"}</span>
                                @endif
                            @elseif ($type === 'select')
                                <select
                                    name="{{ $field }}"
                                    @if ($resource === 'usuarios' && $field === 'role_id') data-user-role-select @endif
                                    class="h-11 rounded-lg border border-[#cfe0f4] bg-white px-3 text-sm font-semibold text-[#10264a] outline-none transition focus:border-[#154a9a] focus:ring-4 focus:ring-[#154a9a]/10"
                                >
                                    <option value="">Selecciona...</option>
                                    @foreach ($options[$meta['options']] ?? [] as $optionValue => $optionLabel)
                                        <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>
                                            {{ $optionLabel }}
                                        </option>
                                    @endforeach
                                </select>
                            @elseif ($type === 'checkbox')
                                <span class="flex h-11 items-center gap-3 rounded-lg border border-[#cfe0f4] bg-[#f8fbff] px-3">
                                    <input
                                        type="checkbox"
                                        name="{{ $field }}"
                                        value="1"
                                        @checked((bool) $value)
                                        class="size-5 rounded border-[#cfe0f4] accent-[#154a9a]"
                                    >
                                    <span class="text-sm font-bold text-[#52698f]">Activo / Si</span>
                                </span>
                            @elseif ($type === 'checkboxes')
                                <div class="grid gap-2 rounded-lg border border-[#cfe0f4] bg-[#f8fbff] p-3 sm:grid-cols-2">
                                    @foreach ($options[$meta['options']] ?? [] as $optionValue => $optionLabel)
                                        <label class="flex min-h-14 cursor-pointer items-center gap-3 rounded-lg border border-[#d9e5f3] bg-white px-3 py-2 text-sm font-black text-[#10264a] shadow-sm transition hover:-translate-y-0.5 hover:border-[#154a9a]">
                                            <input
                                                type="checkbox"
                                                name="{{ $field }}[]"
                                                value="{{ $optionValue }}"
                                                @checked(in_array((string) $optionValue, $checkedValues, true))
                                                class="size-5 rounded border-[#cfe0f4] accent-[#154a9a]"
                                            >
                                            <span>{{ $optionLabel }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @elseif ($type === 'file')
                                <span class="grid gap-3 rounded-lg border border-dashed border-[#cfe0f4] bg-[#f8fbff] p-3">
                                    @if (filled($rawValue))
                                        <span class="flex flex-wrap items-center gap-4">
                                            <img src="{{ asset($rawValue) }}" alt="{{ $meta['label'] }}" class="h-24 w-24 rounded-lg bg-white object-cover shadow-sm">
                                            <span class="break-all rounded-lg bg-white px-3 py-2 text-xs font-bold text-[#52698f] shadow-sm">{{ $rawValue }}</span>
                                        </span>
                                    @endif

                                    <input
                                        type="file"
                                        name="{{ $field }}"
                                        accept="{{ $meta['accept'] ?? null }}"
                                        class="rounded-lg border border-[#cfe0f4] bg-white px-3 py-2 text-sm font-semibold text-[#10264a] outline-none file:mr-4 file:rounded-lg file:border-0 file:bg-[#10264a] file:px-4 file:py-2 file:text-sm file:font-black file:text-white focus:border-[#154a9a] focus:ring-4 focus:ring-[#154a9a]/10"
                                    >
                                </span>
                            @else
                                <input
                                    type="{{ $type }}"
                                    name="{{ $field }}"
                                    value="{{ $type === 'password' ? '' : $displayValue }}"
                                    step="{{ $meta['step'] ?? null }}"
                                    @if ($resource === 'usuarios' && $field === 'password') data-user-password-input @endif
                                    class="h-11 rounded-lg border border-[#cfe0f4] bg-white px-3 text-sm font-semibold text-[#10264a] outline-none transition focus:border-[#154a9a] focus:ring-4 focus:ring-[#154a9a]/10"
                                >
                            @endif

                            @error($field)
                                <span class="rounded-lg border border-red-100 bg-red-50 px-3 py-2 text-sm font-bold text-red-700">{{ $message }}</span>
                            @enderror
                        </label>
                    @endforeach
                </div>

                <div class="sticky bottom-0 z-20 flex flex-col gap-2 border-t border-[#e5eef8] bg-[#f8fbff]/95 px-4 py-4 backdrop-blur sm:flex-row sm:justify-end">
                    <a
                        href="{{ route('admin.crud.index', ['current_team' => $currentTeam, 'resource' => $resource]) }}"
                        class="ui-btn ui-btn-secondary"
                    >
                        Cancelar
                    </a>
                    <button
                        type="submit"
                        class="ui-btn ui-btn-primary"
                    >
                        Guardar cambios
                    </button>
                </div>
            </form>
        </main>
    </div>

    @if ($resource === 'usuarios')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const roleSelect = document.querySelector('[data-user-role-select]');
                const passwordInput = document.querySelector('[data-user-password-input]');
                const roleOptions = @json($options['roles'] ?? []);

                if (! roleSelect || ! passwordInput) {
                    return;
                }

                const isMesero = () => {
                    const label = String(roleOptions[roleSelect.value] || '').toUpperCase();

                    return label.includes('MESERO');
                };

                const normalizePin = () => {
                    passwordInput.value = passwordInput.value.replace(/\D/g, '').slice(0, 4);
                };

                const applyPasswordMode = () => {
                    if (isMesero()) {
                        passwordInput.maxLength = 4;
                        passwordInput.inputMode = 'numeric';
                        passwordInput.placeholder = 'PIN de 4 numeros';
                        normalizePin();

                        return;
                    }

                    passwordInput.maxLength = 255;
                    passwordInput.inputMode = 'text';
                    passwordInput.placeholder = '';
                };

                roleSelect.addEventListener('change', applyPasswordMode);
                passwordInput.addEventListener('input', () => {
                    if (isMesero()) {
                        normalizePin();
                    }
                });

                applyPasswordMode();
            });
        </script>
    @endif
</x-layouts::app>
