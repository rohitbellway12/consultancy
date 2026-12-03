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
        Schema::table('students', function (Blueprint $table) {
            if (!Schema::hasColumn('students', 'english_language_level')) {
                $table->string('english_language_level', 100)->nullable()->after('korean_contact_number');
            }
        });

        // Move any existing English proficiency certs (IELTS, CEFR, TOEFL) out of korean_language_level
        if (Schema::hasColumn('students', 'english_language_level') && Schema::hasColumn('students', 'korean_language_level')) {
            DB::table('students')
                ->whereIn('korean_language_level', ['IELTS', 'CEFR', 'TOEFL'])
                ->whereNull('english_language_level')
                ->update([
                    'english_language_level' => DB::raw('korean_language_level'),
                    'korean_language_level'  => null,
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (Schema::hasColumn('students', 'english_language_level')) {
                $table->dropColumn('english_language_level');
            }
        });
    }
};
