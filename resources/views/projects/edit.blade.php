<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Editar proyecto</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <form method="POST" action="{{ route('projects.update', $project) }}">
                    @method('PUT')
                    @include('projects._form')
                </form>
            </div>
        </div>
    </div>
</x-app-layout>