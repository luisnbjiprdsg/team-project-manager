@php
    $isOwner = $project->isOwner(auth()->user());
    $members = $project->collaborators->prepend($project->owner);
    $initialTab = $errors->has('identifier') ? 'colaboradores'
        : (session('tab') ?? ($errors->hasAny(['name','description','estimated_hours','assigned_to','actual_hours','status']) ? 'tareas' : 'resumen'));
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $project->name }}</h2>
            <span class="px-3 py-1 rounded-full text-sm font-medium {{ $project->status->color() }}">
                {{ $project->status->label() }}
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6" x-data="{ tab: '{{ $initialTab }}' }">

            @if (session('success'))
                <div class="p-4 rounded-lg bg-green-50 text-green-700 border border-green-200">{{ session('success') }}</div>
            @endif

            @if (session('error'))
                <div class="p-4 rounded-lg bg-red-50 text-red-700 border border-red-200">{{ session('error') }}</div>
            @endif

            @if ($errors->hasAny(['name','description','estimated_hours','assigned_to','actual_hours','status']))
                <div class="p-4 rounded-lg bg-red-50 text-red-700 border border-red-200">
                    <ul class="list-disc ps-5 text-sm">
                        @foreach ($errors->all() as $message)
                            @unless ($errors->has('identifier') && $message === $errors->first('identifier'))
                                <li>{{ $message }}</li>
                            @endunless
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Pestañas --}}
            <div class="flex gap-2 border-b border-gray-200">
                @foreach (['resumen' => 'Resumen', 'tareas' => 'Tareas', 'colaboradores' => 'Colaboradores', 'historial' => 'Historial'] as $key => $label)
                    <button type="button" @click="tab = '{{ $key }}'"
                            :class="tab === '{{ $key }}' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                            class="px-4 py-2 -mb-px border-b-2 text-sm font-medium transition">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            {{-- RESUMEN --}}
            <div x-show="tab === 'resumen'" class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <p class="text-gray-700">{{ $project->description }}</p>
                <p class="mt-4 text-sm text-gray-500">Encargado: <strong>{{ $project->owner->full_name }}</strong></p>

                @can('update', $project)
                    <div class="mt-6 flex gap-3">
                        <a href="{{ route('projects.edit', $project) }}"
                           class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Editar</a>

                        <form method="POST" action="{{ route('projects.destroy', $project) }}"
                              onsubmit="return confirm('¿Eliminar este proyecto y todas sus tareas?')">
                            @csrf @method('DELETE')
                            <button class="px-4 py-2 bg-red-600 text-white text-sm rounded-lg hover:bg-red-700">Eliminar</button>
                        </form>
                    </div>
                @endcan
            </div>

            {{-- TAREAS --}}
            <div x-show="tab === 'tareas'" x-cloak class="space-y-6">

                @can('manageTasks', $project)
                    @if ($project->status !== \App\Enums\ProjectStatus::Finalizado)
                        <div x-data="{ open: {{ $errors->hasAny(['name','description','estimated_hours','assigned_to']) ? 'true' : 'false' }} }"
                             class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                            <button type="button" @click="open = !open"
                                    class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">
                                + Nueva tarea
                            </button>

                            <form x-show="open" x-cloak method="POST" action="{{ route('projects.tasks.store', $project) }}"
                                  class="mt-6 grid gap-4 sm:grid-cols-2">
                                @csrf
                                <div>
                                    <x-input-label for="t_name" value="Nombre" />
                                    <x-text-input id="t_name" name="name" type="text" class="block mt-1 w-full"
                                                  :value="old('name')" required maxlength="100" />
                                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                                </div>
                                <div>
                                    <x-text-input id="t_hours" name="estimated_hours" type="number" step="1" min="1" max="999"
              inputmode="numeric" class="block mt-1 w-full" :value="old('estimated_hours')" required />
                                    <x-input-error :messages="$errors->get('estimated_hours')" class="mt-2" />
                                </div>
                                <div class="sm:col-span-2">
                                    <x-input-label for="t_desc" value="Descripción" />
                                    <textarea id="t_desc" name="description" rows="3" required maxlength="1000"
                                              class="block mt-1 w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('description') }}</textarea>
                                    <x-input-error :messages="$errors->get('description')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="t_assign" value="Encargado de la tarea (opcional)" />
                                    <select id="t_assign" name="assigned_to"
                                            class="block mt-1 w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        <option value="">Sin asignar</option>
                                        @foreach ($members as $m)
                                            <option value="{{ $m->id }}" @selected(old('assigned_to') == $m->id)>{{ $m->full_name }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('assigned_to')" class="mt-2" />
                                </div>
                                <div class="sm:col-span-2">
                                    <x-primary-button>Crear tarea</x-primary-button>
                                </div>
                            </form>
                        </div>
                    @endif
                @endcan

                {{-- Tablero --}}
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    @foreach (\App\Enums\TaskStatus::cases() as $column)
                        @php $columnTasks = $project->tasks->where('status', $column); @endphp
                        <div class="bg-gray-50 rounded-xl p-3 border border-gray-200">
                            <div class="flex items-center justify-between mb-3 px-1">
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium {{ $column->color() }}">{{ $column->label() }}</span>
                                <span class="text-xs text-gray-500">{{ $columnTasks->count() }}</span>
                            </div>

                            <div class="space-y-3">
                                @forelse ($columnTasks as $task)
                                    @include('projects._task_card')
                                @empty
                                    <p class="text-center text-xs text-gray-400 py-4">Sin tareas</p>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- COLABORADORES --}}
            <div x-show="tab === 'colaboradores'" x-cloak class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">

                @can('manageMembers', $project)
                    <form method="POST" action="{{ route('projects.members.store', $project) }}" class="mb-6">
                        @csrf
                        <x-input-label for="identifier" value="Agregar colaborador (correo o nombre de usuario)" />
                        <div class="flex gap-2 mt-1">
                            <x-text-input id="identifier" name="identifier" type="text" class="flex-1"
                                          :value="old('identifier')" required maxlength="255" />
                            <x-primary-button>Agregar</x-primary-button>
                        </div>
                        <x-input-error :messages="$errors->get('identifier')" class="mt-2" />
                    </form>
                @endcan

                <ul class="divide-y divide-gray-100">
                    <li class="py-3 flex items-center justify-between">
                        <div>
                            <p class="font-medium text-gray-900">{{ $project->owner->full_name }}</p>
                            <p class="text-sm text-gray-500">{{ '@' . $project->owner->username }} · {{ $project->owner->email }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-indigo-100 text-indigo-700">Encargado</span>
                    </li>

                    @forelse ($project->collaborators as $member)
                        <li class="py-3 flex items-center justify-between">
                            <div>
                                <p class="font-medium text-gray-900">{{ $member->full_name }}</p>
                                <p class="text-sm text-gray-500">{{ '@' . $member->username }} · {{ $member->email }}</p>
                            </div>

                            @can('manageMembers', $project)
                                <form method="POST" action="{{ route('projects.members.destroy', [$project, $member]) }}"
                                      onsubmit="return confirm('¿Quitar a {{ $member->full_name }} del proyecto?')">
                                    @csrf @method('DELETE')
                                    <button class="text-sm text-red-600 hover:text-red-800">Quitar</button>
                                </form>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-700">Colaborador</span>
                            @endcan
                        </li>
                    @empty
                        <li class="py-6 text-center text-sm text-gray-500">Aún no hay colaboradores.</li>
                    @endforelse
                </ul>
            </div>

            {{-- HISTORIAL --}}
        <div x-show="tab === 'historial'" x-cloak class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <h3 class="font-semibold text-gray-900 mb-4">Historial de actividad</h3>

                @forelse ($logs as $log)
            @php
            $dot = match (true) {
                str_starts_with($log->action, 'tarea_eliminada'),
                str_starts_with($log->action, 'colaborador_eliminado') => 'bg-red-500',
                str_starts_with($log->action, 'tarea') => 'bg-indigo-500',
                str_starts_with($log->action, 'colaborador') => 'bg-purple-500',
                default => 'bg-green-500',
            };
        @endphp

        <div class="flex gap-3 pb-5 last:pb-0">
            <div class="flex flex-col items-center">
                <span class="w-3 h-3 rounded-full mt-1.5 {{ $dot }}"></span>
                @unless ($loop->last)
                    <span class="flex-1 w-px bg-gray-200 mt-1"></span>
                @endunless
            </div>

            <div class="flex-1">
                <p class="text-sm text-gray-800">
                    <strong>{{ $log->user?->full_name ?? 'Usuario eliminado' }}</strong>
                    {{ lcfirst($log->description) }}
                </p>
                <p class="text-xs text-gray-500 mt-0.5" title="{{ $log->created_at->format('d/m/Y H:i:s') }}">
                    {{ $log->created_at->format('d/m/Y H:i') }} · {{ $log->created_at->diffForHumans() }}
                </p>
            </div>
        </div>
    @empty
        <p class="text-center text-sm text-gray-500 py-6">Aún no hay actividad registrada.</p>
    @endforelse

    @if ($logs->count() === 100)
        <p class="mt-4 text-xs text-gray-400 text-center">Mostrando los últimos 100 movimientos.</p>
    @endif
</div>

            <a href="{{ route('projects.index') }}" class="inline-block text-sm text-gray-600 hover:text-gray-900">&larr; Volver a proyectos</a>
        </div>
    </div>
</x-app-layout>