@php
    use App\Enums\TaskStatus;

    $user = auth()->user();
    $cases = TaskStatus::cases();
    $idx = array_search($task->status, $cases, true);
    $prev = $cases[$idx - 1] ?? null;
    $next = $cases[$idx + 1] ?? null;
    $locked = $project->status === \App\Enums\ProjectStatus::Finalizado;

    $mine = $task->assigned_to === $user->id;
    $canMove = ! $locked && ($isOwner || ($mine && $task->status !== TaskStatus::Finalizado));
    $canBack = $canMove && $prev;
    $canAdvance = $canMove && $next && ($next !== TaskStatus::Finalizado || $isOwner);
@endphp

<div class="bg-white rounded-lg border border-gray-200 p-4 shadow-sm">
    <h4 class="font-medium text-gray-900">{{ $task->name }}</h4>
    <p class="mt-1 text-xs text-gray-600">{{ $task->description }}</p>

    {{-- Horas estimadas vs reales --}}
    <div class="mt-3 text-xs text-gray-600 space-y-0.5">
        <p>Estimadas: <strong>{{ rtrim(rtrim($task->estimated_hours, '0'), '.') }} h</strong></p>
        @if ($task->actual_hours !== null)
            @php $dev = $task->hours_deviation; @endphp
            <p>Reales: <strong>{{ rtrim(rtrim($task->actual_hours, '0'), '.') }} h</strong>
                <span class="{{ $dev > 0 ? 'text-red-600' : 'text-green-600' }}">
                    ({{ $dev > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($dev, 2, '.', ''), '0'), '.') ?: '0' }} h)
                </span>
            </p>
        @endif
    </div>

    {{-- Asignación --}}
    <div class="mt-3 text-xs">
        @if ($locked || $task->status === TaskStatus::Finalizado && ! $isOwner)
            <p class="text-gray-600">Asignada a: <strong>{{ $task->assignee?->full_name ?? 'Sin asignar' }}</strong></p>
        @elseif ($isOwner)
            <form method="POST" action="{{ route('tasks.assign', $task) }}">
                @csrf @method('PATCH')
                <select name="assigned_to" onchange="this.form.submit()"
                        class="w-full text-xs border-gray-300 rounded-md py-1">
                    <option value="">Sin asignar</option>
                    @foreach ($members as $m)
                        <option value="{{ $m->id }}" @selected($task->assigned_to === $m->id)>{{ $m->full_name }}</option>
                    @endforeach
                </select>
            </form>
        @else
            <p class="text-gray-600">Asignada a: <strong>{{ $task->assignee?->full_name ?? 'Sin asignar' }}</strong></p>
            @if ($task->assigned_to === null)
                <form method="POST" action="{{ route('tasks.assign', $task) }}" class="mt-1">
                    @csrf @method('PATCH')
                    <input type="hidden" name="assigned_to" value="{{ $user->id }}">
                    <button class="text-indigo-600 hover:text-indigo-800">Asignármela</button>
                </form>
            @elseif ($mine)
                <form method="POST" action="{{ route('tasks.assign', $task) }}" class="mt-1">
                    @csrf @method('PATCH')
                    <input type="hidden" name="assigned_to" value="">
                    <button class="text-gray-500 hover:text-gray-700">Soltar tarea</button>
                </form>
            @endif
        @endif
    </div>

    {{-- Cambio de estado --}}
    @if ($canBack || $canAdvance)
        <div class="mt-4 pt-3 border-t border-gray-100 space-y-2">
            @if ($canBack)
                <form method="POST" action="{{ route('tasks.status', $task) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="{{ $prev->value }}">
                    <button class="text-xs text-gray-600 hover:text-gray-900">&larr; {{ $prev->label() }}</button>
                </form>
            @endif

            @if ($canAdvance)
                <form method="POST" action="{{ route('tasks.status', $task) }}" class="flex items-center gap-2">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="{{ $next->value }}">

                    @if ($next === TaskStatus::Finalizado)
                        <input type="number" name="actual_hours" step="1" min="1" max="999" required
                        inputmode="numeric" placeholder="Horas reales"
                        class="w-28 text-xs border-gray-300 rounded-md py-1">
                    @endif

                    <button class="px-2.5 py-1 bg-indigo-600 text-white text-xs rounded-md hover:bg-indigo-700">
                        {{ $next->label() }} &rarr;
                    </button>
                </form>
            @endif
        </div>
    @endif

    {{-- Editar / eliminar (solo encargado) --}}
    @if ($isOwner && ! $locked)
        <div class="mt-3 flex gap-3 text-xs">
            <a href="{{ route('tasks.edit', $task) }}" class="text-indigo-600 hover:text-indigo-800">Editar</a>
            <form method="POST" action="{{ route('tasks.destroy', $task) }}"
                  onsubmit="return confirm('¿Eliminar esta tarea?')">
                @csrf @method('DELETE')
                <button class="text-red-600 hover:text-red-800">Eliminar</button>
            </form>
        </div>
    @endif
</div>