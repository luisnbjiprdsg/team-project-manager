<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;

class ProjectMemberController extends Controller
{
    public function store(Request $request, Project $project)
    {
        $this->authorize('manageMembers', $project);

        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
        ], [
            'identifier.required' => 'Escribe el correo o el nombre de usuario.',
        ]);

        $identifier = trim($data['identifier']);

        // Se busca por correo o por nombre de usuario
        $user = User::where('email', strtolower($identifier))
            ->orWhere('username', $identifier)
            ->first();

        if (! $user) {
            return back()->withErrors(['identifier' => 'No existe un usuario con ese correo o nombre de usuario.']);
        }

        if ($project->isOwner($user)) {
            return back()->withErrors(['identifier' => 'Ese usuario ya es el encargado del proyecto.']);
        }

        if ($project->collaborators()->where('users.id', $user->id)->exists()) {
            return back()->withErrors(['identifier' => 'Ese usuario ya es colaborador.']);
        }

        $project->collaborators()->attach($user->id);

        ActivityLog::record($project, 'colaborador_agregado', "Agregó a {$user->full_name} como colaborador");

        return back()->with('success', "{$user->full_name} fue agregado al proyecto.")->with('tab', 'colaboradores');
    }

    public function destroy(Project $project, User $user)
    {
        $this->authorize('manageMembers', $project);

        if (! $project->collaborators()->where('users.id', $user->id)->exists()) {
            return back()->withErrors(['identifier' => 'Ese usuario no es colaborador del proyecto.']);
        }

        $project->collaborators()->detach($user->id);

        // Las tareas que tenía asignadas quedan sin responsable
        $project->tasks()->where('assigned_to', $user->id)->update(['assigned_to' => null]);

        ActivityLog::record($project, 'colaborador_eliminado', "Eliminó a {$user->full_name} del proyecto");

        return back()->with('success', "{$user->full_name} fue eliminado del proyecto.")->with('tab', 'colaboradores');
    }
}