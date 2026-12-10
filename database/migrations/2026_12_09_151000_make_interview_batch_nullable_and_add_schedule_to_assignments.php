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
        Schema::table('interview_assignments', function (Blueprint $table) {
            $table->dropForeign(['interview_batch_id']);
        });

        Schema::table('interview_assignments', function (Blueprint $table) {
            $table->unsignedBigInteger('interview_batch_id')->nullable()->change();
            $table->foreign('interview_batch_id')
                ->references('id')
                ->on('interview_batches')
                ->cascadeOnDelete();

            if (!Schema::hasColumn('interview_assignments', 'interview_date')) {
                $table->date('interview_date')->nullable()->after('interview_batch_id');
            }
            if (!Schema::hasColumn('interview_assignments', 'start_time')) {
                $table->time('start_time')->nullable()->after('interview_date');
            }
            if (!Schema::hasColumn('interview_assignments', 'end_time')) {
                $table->time('end_time')->nullable()->after('start_time');
            }
            if (!Schema::hasColumn('interview_assignments', 'interview_location')) {
                $table->string('interview_location')->nullable()->after('end_time');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('interview_assignments', function (Blueprint $table) {
            $cols = array_filter(
                ['interview_date', 'start_time', 'end_time', 'interview_location'],
                fn ($c) => Schema::hasColumn('interview_assignments', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn(array_values($cols));
            }
        });
    }
};
