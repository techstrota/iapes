<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('project_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intern_team_id')->constrained('intern_teams')->cascadeOnDelete();
            $table->foreignId('intern_id')->nullable()->constrained('interns')->nullOnDelete();
            $table->string('module_name');
            $table->text('description')->nullable();
            $table->string('role')->nullable();
            $table->string('status')->default('in_progress');
            $table->timestamps();

            $table->index(['intern_team_id', 'intern_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_modules');
    }
};
