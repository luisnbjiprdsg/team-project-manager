@csrf

<div>
    <x-input-label for="name" value="Nombre del proyecto" />
    <x-text-input id="name" name="name" type="text" class="block mt-1 w-full"
                  :value="old('name', $project->name ?? '')" required maxlength="100" />
    <x-input-error :messages="$errors->get('name')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="description" value="Descripción" />
    <textarea id="description" name="description" rows="4" required maxlength="1000"
              class="block mt-1 w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('description', $project->description ?? '') }}</textarea>
    <x-input-error :messages="$errors->get('description')" class="mt-2" />
</div>

@isset($project)
    <div class="mt-4">
        <x-input-label for="status" value="Estado" />
        <select id="status" name="status"
                class="block mt-1 w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            @foreach (\App\Enums\ProjectStatus::cases() as $case)
                <option value="{{ $case->value }}" @selected(old('status', $project->status->value) === $case->value)>
                    {{ $case->label() }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('status')" class="mt-2" />
    </div>
@endisset

<div class="mt-6 flex items-center gap-3">
    <x-primary-button>Guardar</x-primary-button>
    <a href="{{ route('projects.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Cancelar</a>
</div>