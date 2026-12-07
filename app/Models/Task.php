<?php

namespace App\Models;

use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    protected $fillable = [
        'project_id', 'name', 'description', 'assigned_to',
        'status', 'estimated_hours', 'actual_hours',
    ];

    protected $casts = [
        'status' => TaskStatus::class,
        'estimated_hours' => 'decimal:2',
        'actual_hours' => 'decimal:2',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    // Positivo = se pasó de lo estimado
    public function getHoursDeviationAttribute(): ?float
    {
        return $this->actual_hours !== null
            ? (float) $this->actual_hours - (float) $this->estimated_hours
            : null;
    }
}