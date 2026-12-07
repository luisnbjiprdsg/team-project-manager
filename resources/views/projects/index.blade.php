<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Mis proyectos</h2>
            <a href="{{ route('projects.create') }}"
               class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition">
                + Nuevo proyecto
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="mb-6 p-4 rounded-lg bg-green-50 text-green-700 border border-green-200">
                    {{ session('success') }}
                </div>
            @endif

            {{-- FILTRO RÁPIDO POR STATUS --}}
            @php
                $tabs = [
                    '' => 'Todos',
                    'agendado' => 'Agendado',
                    'en_proceso' => 'En proceso',
                    'finalizado' => 'Finalizado',
                ];
                $current = $status?->value ?? '';
            @endphp

            <div class="flex flex-wrap gap-2 mb-6">
                @foreach ($tabs as $value => $label)
                    <a href="{{ route('projects.index', $value !== '' ? ['status' => $value] : []) }}"
                       class="px-4 py-2 rounded-full text-sm font-medium transition
                       {{ $current === $value
                            ? 'bg-indigo-600 text-white shadow'
                            : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
                        {{ $label }}
                        <span class="ml-1 text-xs opacity-75">({{ $counts[$value] }})</span>
                    </a>
                @endforeach
            </div>

            {{-- TARJETAS --}}
            @forelse ($projects as $project)
                @if ($loop->first)
                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @endif

                @php
                    $pct = $project->tasks_count > 0
                        ? round($project->done_tasks_count / $project->tasks_count * 100)
                        : 0;
                @endphp

                <a href="{{ route('projects.show', $project) }}"
                   class="block bg-white rounded-xl shadow-sm border border-gray-100 p-6 hover:shadow-md transition">
                    <div class="flex items-start justify-between gap-3">
                        <h3 class="font-semibold text-lg text-gray-900">{{ $project->name }}</h3>
                        <span class="shrink-0 px-2.5 py-1 rounded-full text-xs font-medium {{ $project->status->color() }}">
                            {{ $project->status->label() }}
                        </span>
                    </div>
                    <p class="mt-2 text-sm text-gray-600 line-clamp-2">{{ $project->description }}</p>

                    <div class="mt-4">
                        <div class="flex justify-between text-xs text-gray-500 mb-1">
                            <span>{{ $project->done_tasks_count }}/{{ $project->tasks_count }} tareas</span>
                            <span>{{ $pct }}%</span>
                        </div>
                        <div class="h-2 rounded-full bg-gray-100 overflow-hidden">
                            <div class="h-full bg-indigo-500" style="width: {{ $pct }}%"></div>
                        </div>
                        <p class="mt-3 text-xs text-gray-500">Encargado: {{ $project->owner->full_name }}</p>
                    </div>
                </a>

                @if ($loop->last)
                    </div>
                @endif
            @empty
                <div class="text-center py-16 bg-white rounded-xl border border-dashed border-gray-300">
                    <p class="text-gray-500">No hay proyectos en esta vista.</p>
                </div>
            @endforelse

        </div>
    </div>
</x-app-layout>