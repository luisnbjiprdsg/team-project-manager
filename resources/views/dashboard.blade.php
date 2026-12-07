<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Hola, {{ auth()->user()->name }} 👋
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">

            {{-- Tarjetas de resumen --}}
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['Mis proyectos', $stats['projects'], 'text-indigo-600'],
                    ['En proceso', $stats['active'], 'text-blue-600'],
                    ['Finalizados', $stats['finished'], 'text-green-600'],
                    ['Mis tareas pendientes', $stats['pending_tasks'], 'text-yellow-600'],
                ] as [$label, $value, $color])
                    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                        <p class="text-sm text-gray-500">{{ $label }}</p>
                        <p class="mt-1 text-3xl font-bold {{ $color }}">{{ $value }}</p>
                    </div>
                @endforeach
            </div>

            <div class="grid gap-6 lg:grid-cols-3">

                {{-- Mis tareas --}}
                <div class="lg:col-span-2 bg-white rounded-xl border border-gray-100 shadow-sm p-6">
                    <h3 class="font-semibold text-gray-900 mb-4">Mis tareas pendientes</h3>

                    <ul class="divide-y divide-gray-100">
                        @forelse ($myTasks as $task)
                            <li class="py-3 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('projects.show', $task->project) }}"
                                       class="font-medium text-gray-900 hover:text-indigo-600 truncate block">
                                        {{ $task->name }}
                                    </a>
                                    <p class="text-xs text-gray-500">
                                        {{ $task->project->name }} · {{ rtrim(rtrim($task->estimated_hours, '0'), '.') }} h estimadas
                                    </p>
                                </div>
                                <span class="shrink-0 px-2.5 py-1 rounded-full text-xs font-medium {{ $task->status->color() }}">
                                    {{ $task->status->label() }}
                                </span>
                            </li>
                        @empty
                            <li class="py-8 text-center text-sm text-gray-500">No tienes tareas pendientes. 🎉</li>
                        @endforelse
                    </ul>
                </div>

                {{-- Horas --}}
                <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
                    <h3 class="font-semibold text-gray-900 mb-4">Mis horas (tareas finalizadas)</h3>

                    @php
                        $est = (float) $hours->est;
                        $act = (float) $hours->act;
                        $pct = $est > 0 ? min(100, round($act / $est * 100)) : 0;
                    @endphp

                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between"><dt class="text-gray-500">Estimadas</dt><dd class="font-medium">{{ number_format($est, 1) }} h</dd></div>
                        <div class="flex justify-between"><dt class="text-gray-500">Reales</dt><dd class="font-medium">{{ number_format($act, 1) }} h</dd></div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500">Diferencia</dt>
                            <dd class="font-medium {{ $act > $est ? 'text-red-600' : 'text-green-600' }}">
                                {{ $act > $est ? '+' : '' }}{{ number_format($act - $est, 1) }} h
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-4 h-2 rounded-full bg-gray-100 overflow-hidden">
                        <div class="h-full {{ $act > $est ? 'bg-red-500' : 'bg-green-500' }}" style="width: {{ $pct }}%"></div>
                    </div>
                </div>
            </div>

            {{-- Actividad reciente --}}
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
                <h3 class="font-semibold text-gray-900 mb-4">Actividad reciente</h3>

                <ul class="space-y-3">
                    @forelse ($recent as $log)
                        <li class="text-sm text-gray-700">
                            <strong>{{ $log->user?->full_name ?? 'Usuario eliminado' }}</strong>
                            {{ lcfirst($log->description) }}
                            <span class="text-gray-400">· {{ $log->project->name }} · {{ $log->created_at->diffForHumans() }}</span>
                        </li>
                    @empty
                        <li class="text-center text-sm text-gray-500 py-4">Aún no hay actividad.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>