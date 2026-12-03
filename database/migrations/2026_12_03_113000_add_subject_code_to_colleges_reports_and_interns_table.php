<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('colleges', function (Blueprint $table) {
            if (!Schema::hasColumn('colleges', 'default_subject_code')) {
                $table->string('default_subject_code')->nullable()->after('progress_report_template');
            }
        });

        Schema::table('progress_reports', function (Blueprint $table) {
            if (!Schema::hasColumn('progress_reports', 'subject_code_name')) {
                $table->string('subject_code_name')->nullable()->after('progress_report_template');
            }
        });

        Schema::table('interns', function (Blueprint $table) {
            if (!Schema::hasColumn('interns', 'subject_code_name')) {
                $table->string('subject_code_name')->nullable()->after('external_guide_name');
            }
        });

        // Pre-populate SVIT colleges with the current default if blank
        DB::table('colleges')
            ->where(function ($q) {
                $q->whereRaw('LOWER(name) LIKE ?', ['%svit%'])
                  ->orWhereRaw('LOWER(name) LIKE ?', ['%sardar vallabhbhai patel%'])
                  ->orWhere('progress_report_template', 'svit');
            })
            ->whereNull('default_subject_code')
            ->update(['default_subject_code' => 'US06SEBIT07 - Internship']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('colleges', function (Blueprint $table) {
            if (Schema::hasColumn('colleges', 'default_subject_code')) {
                $table->dropColumn('default_subject_code');
            }
        });

        Schema::table('progress_reports', function (Blueprint $table) {
            if (Schema::hasColumn('progress_reports', 'subject_code_name')) {
                $table->dropColumn('subject_code_name');
            }
        });

        Schema::table('interns', function (Blueprint $table) {
            if (Schema::hasColumn('interns', 'subject_code_name')) {
                $table->dropColumn('subject_code_name');
            }
        });
    }
};
