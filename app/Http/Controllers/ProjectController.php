<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Http\Requests\ProjectRequest;
use App\Models\ActivityLog;
use App\Models\Project;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        // Filtro rápido por status: solo acepta valores válidos del enum
        $status = ProjectStatus::tryFrom((string) $request->query('status'));

        $projects = Project::forUser($request->user())
    ->with('owner')
    ->withCount([
        'tasks',
        'tasks as done_tasks_count' => fn ($q) => $q->where('status', 'finalizado'),
    ])
    ->when($status, fn ($q) => $q->where('status', $status->value))
    ->latest()
    ->get();

        // Contadores para las pestañas
        $base = Project::forUser($request->user());
        $counts = [
            '' => (clone $base)->count(),
            'agendado' => (clone $base)->where('status', 'agendado')->count(),
            'en_proceso' => (clone $base)->where('status', 'en_proceso')->count(),
            'finalizado' => (clone $base)->where('status', 'finalizado')->count(),
        ];

        return view('projects.index', compact('projects', 'counts', 'status'));
    }

    public function create()
    {
        return view('projects.create');
    }

    public function store(ProjectRequest $request)
    {
        // Regla 2: quien lo crea es el encargado, y inicia como "agendado"
        $project = Project::create([
            'name' => $request->name,
            'description' => $request->description,
            'status' => ProjectStatus::Agendado,
            'owner_id' => $request->user()->id,
        ]);

        ActivityLog::record($project, 'proyecto_creado', "Creó el proyecto «{$project->name}»");

        return redirect()->route('projects.show', $project)
            ->with('success', 'Proyecto creado correctamente.');
    }

    public function show(Project $project)
{
    $this->authorize('view', $project);

    $project->load(['owner', 'collaborators', 'tasks.assignee']);

    // del reciente al mas viejo
    $logs = $project->activityLogs()->with('user')->limit(100)->get();

    return view('projects.show', compact('project', 'logs'));
}

    public function edit(Project $project)
    {
        $this->authorize('update', $project);

        return view('projects.edit', compact('project'));
    }

    public function update(ProjectRequest $request, Project $project)
    {
        $this->authorize('update', $project);

        $newStatus = $request->filled('status')
            ? ProjectStatus::from($request->status)
            : $project->status;

        // Regla 7: no se puede finalizar si hay tareas sin terminar
        if ($newStatus === ProjectStatus::Finalizado
            && $project->status !== ProjectStatus::Finalizado
            && ! $project->canBeFinalized()) {
            return back()->withInput()->withErrors([
                'status' => 'No puedes finalizar el proyecto: hay tareas sin terminar.',
            ]);
        }

        $oldStatus = $project->status;

        $project->update([
            'name' => $request->name,
            'description' => $request->description,
            'status' => $newStatus,
        ]);

        if ($newStatus !== $oldStatus) {
    ActivityLog::record($project, 'proyecto_estado',
        "Cambió el estado del proyecto de {$oldStatus->label()} a {$newStatus->label()}");
} else {
    ActivityLog::record($project, 'proyecto_actualizado', "Actualizó el proyecto «{$project->name}»");
}

        return redirect()->route('projects.show', $project)
            ->with('success', 'Proyecto actualizado correctamente.');
    }

    public function destroy(Project $project)
    {
        $this->authorize('delete', $project);

        $project->delete();

        return redirect()->route('projects.index')
            ->with('success', 'Proyecto eliminado.');
    }
}
