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
        Schema::table('students', function (Blueprint $table) {
            if (!Schema::hasColumn('students', 'university_id')) {
                $table->foreignId('university_id')->nullable()->after('agent_id')->constrained('universities')->nullOnDelete();
            }
            if (!Schema::hasColumn('students', 'korean_language_level')) {
                $table->string('korean_language_level')->nullable()->after('korean_contact_number');
            }
            if (!Schema::hasColumn('students', 'interview_mode')) {
                $table->string('interview_mode')->nullable()->after('korean_language_level');
            }
            if (!Schema::hasColumn('students', 'interview_notes')) {
                $table->text('interview_notes')->nullable()->after('interview_mode');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (Schema::hasColumn('students', 'university_id')) {
                $table->dropForeign(['university_id']);
                $table->dropColumn('university_id');
            }
            if (Schema::hasColumn('students', 'korean_language_level')) {
                $table->dropColumn('korean_language_level');
            }
            if (Schema::hasColumn('students', 'interview_mode')) {
                $table->dropColumn('interview_mode');
            }
            if (Schema::hasColumn('students', 'interview_notes')) {
                $table->dropColumn('interview_notes');
            }
        });
    }
};
