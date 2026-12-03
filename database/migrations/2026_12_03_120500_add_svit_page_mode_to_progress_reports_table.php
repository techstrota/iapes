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
        Schema::table('progress_reports', function (Blueprint $table) {
            if (!Schema::hasColumn('progress_reports', 'subject_code_name')) {
                $table->string('subject_code_name')->nullable()->after('progress_report_template');
            }
            if (!Schema::hasColumn('progress_reports', 'svit_page_mode')) {
                $table->string('svit_page_mode', 30)->default('both')->after('subject_code_name');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('progress_reports', function (Blueprint $table) {
            if (Schema::hasColumn('progress_reports', 'svit_page_mode')) {
                $table->dropColumn('svit_page_mode');
            }
        });
    }
};
