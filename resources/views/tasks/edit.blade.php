<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Editar tarea</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <form method="POST" action="{{ route('tasks.update', $task) }}">
                    @csrf @method('PUT')

                    <div>
                        <x-input-label for="name" value="Nombre" />
                        <x-text-input id="name" name="name" type="text" class="block mt-1 w-full"
                                      :value="old('name', $task->name)" required maxlength="100" />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div class="mt-4">
                        <x-input-label for="description" value="Descripción" />
                        <textarea id="description" name="description" rows="4" required maxlength="1000"
                                  class="block mt-1 w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('description', $task->description) }}</textarea>
                        <x-input-error :messages="$errors->get('description')" class="mt-2" />
                    </div>

                    <div class="mt-4">
                        <x-input-label for="estimated_hours" value="Horas estimadas" />
                        <x-text-input id="estimated_hours" name="estimated_hours" type="number" step="1" min="1" max="999"
                                      inputmode="numeric" class="block mt-1 w-full"
                                      :value="old('estimated_hours', (int) $task->estimated_hours)" required />
                        <x-input-error :messages="$errors->get('estimated_hours')" class="mt-2" />
                    </div>

                    <div class="mt-4">
                        <x-input-label for="assigned_to" value="Encargado de la tarea" />
                        <select id="assigned_to" name="assigned_to"
                                class="block mt-1 w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Sin asignar</option>
                            @foreach ($members as $m)
                                <option value="{{ $m->id }}" @selected((int) old('assigned_to', $task->assigned_to) === $m->id)>{{ $m->full_name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('assigned_to')" class="mt-2" />
                    </div>

                    <div class="mt-6 flex items-center gap-3">
                        <x-primary-button>Guardar</x-primary-button>
                        <a href="{{ route('projects.show', $project) }}" class="text-sm text-gray-600 hover:text-gray-900">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>