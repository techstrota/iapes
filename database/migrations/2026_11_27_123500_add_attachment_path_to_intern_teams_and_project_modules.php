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
        Schema::table('intern_teams', function (Blueprint $table) {
            if (! Schema::hasColumn('intern_teams', 'attachment_path')) {
                $table->string('attachment_path', 255)->nullable()->after('project_description');
            }
        });

        Schema::table('project_modules', function (Blueprint $table) {
            if (! Schema::hasColumn('project_modules', 'attachment_path')) {
                $table->string('attachment_path', 255)->nullable()->after('description');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('intern_teams', function (Blueprint $table) {
            if (Schema::hasColumn('intern_teams', 'attachment_path')) {
                $table->dropColumn('attachment_path');
            }
        });

        Schema::table('project_modules', function (Blueprint $table) {
            if (Schema::hasColumn('project_modules', 'attachment_path')) {
                $table->dropColumn('attachment_path');
            }
        });
    }
};
