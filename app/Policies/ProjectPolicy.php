<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    // Ver: encargado o colaborador (regla 4)
    public function view(User $user, Project $project): bool
    {
        return $project->hasMember($user);
    }

    // Editar y eliminar: solo el encargado
    public function update(User $user, Project $project): bool
    {
        return $project->isOwner($user);
    }

    public function delete(User $user, Project $project): bool
    {
        return $project->isOwner($user);
    }

    // Agregar o quitar colaboradores (regla 3)
    public function manageMembers(User $user, Project $project): bool
    {
        return $project->isOwner($user);
    }

    // Crear, editar y eliminar tareas
public function manageTasks(User $user, Project $project): bool
{
    return $project->isOwner($user);
}
}