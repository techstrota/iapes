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
        Schema::table('interns', function (Blueprint $table) {
            if (!Schema::hasColumn('interns', 'internal_guide_name')) {
                $table->string('internal_guide_name')->nullable()->after('skills');
            }
            if (!Schema::hasColumn('interns', 'external_guide_name')) {
                $table->string('external_guide_name')->nullable()->after('internal_guide_name');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('interns', function (Blueprint $table) {
            $colsToDrop = [];
            if (Schema::hasColumn('interns', 'internal_guide_name')) {
                $colsToDrop[] = 'internal_guide_name';
            }
            if (Schema::hasColumn('interns', 'external_guide_name')) {
                $colsToDrop[] = 'external_guide_name';
            }
            if (!empty($colsToDrop)) {
                $table->dropColumn($colsToDrop);
            }
        });
    }
};
