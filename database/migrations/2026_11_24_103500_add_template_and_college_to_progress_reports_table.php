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
            if (! Schema::hasColumn('progress_reports', 'progress_report_template')) {
                $table->string('progress_report_template', 50)->default('default')->after('report_type');
            }
            if (! Schema::hasColumn('progress_reports', 'college_name')) {
                $table->string('college_name', 255)->nullable()->after('team_id');
            }
            if (! Schema::hasColumn('progress_reports', 'college_id')) {
                $table->unsignedBigInteger('college_id')->nullable()->after('college_name');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('progress_reports', function (Blueprint $table) {
            if (Schema::hasColumn('progress_reports', 'college_id')) {
                $table->dropColumn('college_id');
            }
            if (Schema::hasColumn('progress_reports', 'college_name')) {
                $table->dropColumn('college_name');
            }
            if (Schema::hasColumn('progress_reports', 'progress_report_template')) {
                $table->dropColumn('progress_report_template');
            }
        });
    }
};
