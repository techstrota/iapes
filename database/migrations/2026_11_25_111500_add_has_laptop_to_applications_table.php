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
        if (Schema::hasTable('applications') && !Schema::hasColumn('applications', 'has_laptop')) {
            Schema::table('applications', function (Blueprint $table) {
                $table->string('has_laptop')->nullable()->after('skills');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('applications') && Schema::hasColumn('applications', 'has_laptop')) {
            Schema::table('applications', function (Blueprint $table) {
                $table->dropColumn('has_laptop');
            });
        }
    }
};
