<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function store(Request $request, Project $project)
    {
        $this->authorize('manageTasks', $project);

        if ($locked = $this->locked($project)) {
            return $locked;
        }

        $data = $this->validated($request, $project);

        $task = $project->tasks()->create($data + ['status' => TaskStatus::Agendado]);

        ActivityLog::record($project, 'tarea_creada', "Creó la tarea «{$task->name}»");

        return $this->back($project, 'Tarea creada correctamente.');
    }

    public function edit(Task $task)
    {
        $project = $task->project;
        $this->authorize('manageTasks', $project);

        $members = $project->collaborators->prepend($project->owner);

        return view('tasks.edit', compact('task', 'project', 'members'));
    }

    public function update(Request $request, Task $task)
    {
        $project = $task->project;
        $this->authorize('manageTasks', $project);

        if ($locked = $this->locked($project)) {
            return $locked;
        }

        $task->update($this->validated($request, $project));

        ActivityLog::record($project, 'tarea_actualizada', "Editó la tarea «{$task->name}»");

        return $this->back($project, 'Tarea actualizada.');
    }

    public function destroy(Task $task)
    {
        $project = $task->project;
        $this->authorize('manageTasks', $project);

        if ($locked = $this->locked($project)) {
            return $locked;
        }

        $task->delete();

        ActivityLog::record($project, 'tarea_eliminada', "Eliminó la tarea «{$task->name}»");

        return $this->back($project, 'Tarea eliminada.');
    }

    // Regla 5 y 9: cambiar estado
    public function updateStatus(Request $request, Task $task)
    {
        $project = $task->project;
        $this->authorize('view', $project);

        if ($locked = $this->locked($project)) {
            return $locked;
        }

        $data = $request->validate([
            'status' => ['required', Rule::enum(TaskStatus::class)],
            'actual_hours' => [
                Rule::requiredIf($request->status === TaskStatus::Finalizado->value),
                'nullable', 'integer', 'min:1', 'max:999',
            ],
        ], [
            'actual_hours.required' => 'Para finalizar la tarea debes ingresar las horas reales invertidas.',
            'actual_hours.integer' => 'Las horas reales deben ser un número entero (1, 2, 3...).',
            'actual_hours.min' => 'Las horas reales deben ser al menos 1.',
        ]);

        $new = TaskStatus::from($data['status']);
        $old = $task->status;
        $user = $request->user();
        $isOwner = $project->isOwner($user);

        if ($new === $old) {
            return $this->back($project);
        }

        if (! $isOwner) {
            if ($task->assigned_to !== $user->id) {
                return $this->back($project, null, 'Solo puedes mover las tareas que tienes asignadas.');
            }
            if ($old === TaskStatus::Finalizado || $new === TaskStatus::Finalizado) {
                return $this->back($project, null, 'Solo el encargado del proyecto puede finalizar tareas o reabrirlas.');
            }
        }

        $task->status = $new;

        if ($new === TaskStatus::Finalizado) {
            $task->actual_hours = $data['actual_hours'];
        } elseif ($old === TaskStatus::Finalizado) {
            $task->actual_hours = null; // al reabrir se vuelve a capturar
        }

        $task->save();

        ActivityLog::record($project, 'tarea_estado',
            "Movió la tarea «{$task->name}» de {$old->label()} a {$new->label()}");

        return $this->back($project, 'Estado de la tarea actualizado.');
    }

    // Regla 6: asignar
    public function assign(Request $request, Task $task)
    {
        $project = $task->project;
        $this->authorize('view', $project);

        if ($locked = $this->locked($project)) {
            return $locked;
        }

        $data = $request->validate(['assigned_to' => ['nullable', 'integer']]);
        $target = isset($data['assigned_to']) ? (int) $data['assigned_to'] : null;
        $user = $request->user();

        if ($project->isOwner($user)) {
            if ($target !== null && ! in_array($target, $this->memberIds($project), true)) {
                return $this->back($project, null, 'Ese usuario no pertenece al proyecto.');
            }
        } else {
            if ($task->status === TaskStatus::Finalizado) {
                return $this->back($project, null, 'No puedes modificar una tarea finalizada.');
            }

            $takesIt = $target === $user->id && in_array($task->assigned_to, [null, $user->id], true);
            $releasesIt = $target === null && $task->assigned_to === $user->id;

            if (! $takesIt && ! $releasesIt) {
                return $this->back($project, null, 'Solo puedes asignarte tareas libres o soltar las tuyas.');
            }
        }

        $task->update(['assigned_to' => $target]);

        $who = $target ? $task->fresh()->assignee->full_name : 'nadie';
        ActivityLog::record($project, 'tarea_asignada', "Asignó la tarea «{$task->name}» a {$who}");

        return $this->back($project, 'Asignación actualizada.');
    }

    // Auxiliares

    private function validated(Request $request, Project $project): array
    {
        $request->merge([
            'name' => trim((string) $request->name),
            'description' => trim((string) $request->description),
        ]);

        return $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'description' => ['required', 'string', 'min:5', 'max:1000'],
            'estimated_hours' => ['required', 'integer', 'min:1', 'max:999'],
            'assigned_to' => ['nullable', 'integer', Rule::in($this->memberIds($project))],
        ], [
            'name.required' => 'El nombre de la tarea es obligatorio.',
            'name.min' => 'El nombre debe tener al menos 3 caracteres.',
            'description.required' => 'La descripción es obligatoria.',
            'description.min' => 'La descripción debe tener al menos 5 caracteres.',
            'estimated_hours.required' => 'Las horas estimadas son obligatorias.',
            'estimated_hours.integer' => 'Las horas estimadas deben ser un número entero (1, 2, 3...).',
            'estimated_hours.min' => 'Las horas estimadas deben ser al menos 1.',
            'assigned_to.in' => 'Solo puedes asignar a miembros del proyecto.',
        ]);
    }

    private function memberIds(Project $project): array
    {
        return $project->collaborators()->pluck('users.id')
            ->push($project->owner_id)->map(fn ($id) => (int) $id)->all();
    }

    // Un proyecto finalizado ya no se modifica
    private function locked(Project $project)
    {
        if ($project->status === ProjectStatus::Finalizado) {
            return $this->back($project, null, 'El proyecto está finalizado; ya no se pueden modificar sus tareas.');
        }

        return null;
    }

    private function back(Project $project, ?string $success = null, ?string $error = null)
    {
        $redirect = redirect()->route('projects.show', $project)->with('tab', 'tareas');

        if ($success) {
            $redirect->with('success', $success);
        }
        if ($error) {
            $redirect->with('error', $error);
        }

        return $redirect;
    }
}