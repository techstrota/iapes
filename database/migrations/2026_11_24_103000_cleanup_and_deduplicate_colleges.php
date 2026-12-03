<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Models\ReportManagement\College;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Group colleges by lowercase cleaned name and merge duplicates
        $colleges = DB::table('colleges')->get();
        $grouped = $colleges->groupBy(function ($c) {
            return mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $c->name)));
        });

        $canonicalMap = [];

        foreach ($grouped as $key => $items) {
            if (empty($key)) {
                continue;
            }

            // Pick canonical: prefer one with university_name or lowest id
            $canonical = $items->first(fn ($c) => filled($c->university_name)) ?? $items->first();
            $formattedName = College::formatTitleCase($canonical->name);

            // Merge university_name if missing
            $univ = $canonical->university_name;
            if (blank($univ)) {
                $withUniv = $items->first(fn ($c) => filled($c->university_name));
                if ($withUniv) {
                    $univ = $withUniv->university_name;
                }
            }

            DB::table('colleges')->where('id', $canonical->id)->update([
                'name'            => $formattedName,
                'university_name' => $univ,
            ]);

            $canonicalMap[$key] = $formattedName;

            if ($items->count() > 1) {
                foreach ($items as $item) {
                    if ($item->id === $canonical->id) {
                        continue;
                    }

                    // Reassign foreign relations if college_evaluations table exists
                    if (Schema::hasTable('college_evaluations')) {
                        DB::table('college_evaluations')->where('college_id', $item->id)->update(['college_id' => $canonical->id]);
                    }

                    DB::table('colleges')->where('id', $item->id)->delete();
                }
            }
        }

        // 2. Standardize existing college names in interns table
        if (Schema::hasTable('interns') && Schema::hasColumn('interns', 'college')) {
            $interns = DB::table('interns')->whereNotNull('college')->where('college', '!=', '')->get(['id', 'college']);
            foreach ($interns as $intern) {
                $raw = trim(preg_replace('/\s+/', ' ', (string) $intern->college));
                $lower = mb_strtolower($raw);
                $canonical = $canonicalMap[$lower] ?? College::normalizeName($raw);
                if ($canonical && $intern->college !== $canonical) {
                    DB::table('interns')->where('id', $intern->id)->update(['college' => $canonical]);
                }
            }
        }

        // 3. Standardize existing college names in offer_letters table
        if (Schema::hasTable('offer_letters') && Schema::hasColumn('offer_letters', 'college')) {
            $offers = DB::table('offer_letters')->whereNotNull('college')->where('college', '!=', '')->get(['id', 'college']);
            foreach ($offers as $offer) {
                $raw = trim(preg_replace('/\s+/', ' ', (string) $offer->college));
                $lower = mb_strtolower($raw);
                $canonical = $canonicalMap[$lower] ?? College::normalizeName($raw);
                if ($canonical && $offer->college !== $canonical) {
                    DB::table('offer_letters')->where('id', $offer->id)->update(['college' => $canonical]);
                }
            }
        }

        // 4. Standardize existing college names in applications table
        if (Schema::hasTable('applications') && Schema::hasColumn('applications', 'college')) {
            $apps = DB::table('applications')->whereNotNull('college')->where('college', '!=', '')->get(['id', 'college']);
            foreach ($apps as $app) {
                $raw = trim(preg_replace('/\s+/', ' ', (string) $app->college));
                $lower = mb_strtolower($raw);
                $canonical = $canonicalMap[$lower] ?? College::normalizeName($raw);
                if ($canonical && $app->college !== $canonical) {
                    DB::table('applications')->where('id', $app->id)->update(['college' => $canonical]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No down migration needed for data normalization
    }
};
