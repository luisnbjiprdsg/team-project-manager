<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        $projects = Project::forUser($user);

        $stats = [
            'projects' => (clone $projects)->count(),
            'active' => (clone $projects)->where('status', 'en_proceso')->count(),
            'finished' => (clone $projects)->where('status', 'finalizado')->count(),
            'pending_tasks' => Task::where('assigned_to', $user->id)
                ->where('status', '!=', 'finalizado')->count(),
        ];

        // Mis horas: estimadas contra reales en tareas finalizadas
        $hours = Task::where('assigned_to', $user->id)
            ->where('status', 'finalizado')
            ->selectRaw('COALESCE(SUM(estimated_hours),0) as est, COALESCE(SUM(actual_hours),0) as act')
            ->first();

        $myTasks = Task::with('project')
            ->where('assigned_to', $user->id)
            ->where('status', '!=', 'finalizado')
            ->latest('updated_at')
            ->limit(8)
            ->get();

        $recent = ActivityLog::with(['user', 'project'])
            ->whereIn('project_id', Project::forUser($user)->select('projects.id'))
            ->latest()
            ->limit(8)
            ->get();

        return view('dashboard', compact('stats', 'hours', 'myTasks', 'recent'));
    }
}