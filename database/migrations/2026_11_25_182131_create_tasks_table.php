<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
public function up(): void
{
    Schema::create('tasks', function (Blueprint $table) {
        $table->id();
        $table->foreignId('project_id')->constrained()->cascadeOnDelete();
        $table->string('name', 100);
        $table->text('description');
        $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
        $table->string('status')->default('agendado');
        $table->decimal('estimated_hours', 6, 2);
        $table->decimal('actual_hours', 6, 2)->nullable();
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('tasks');
}
};