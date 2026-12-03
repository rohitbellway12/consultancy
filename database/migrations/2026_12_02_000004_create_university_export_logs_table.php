<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('university_export_logs')) {
            Schema::create('university_export_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('university_id')->constrained('universities')->cascadeOnDelete();
                $table->string('export_type', 30); // excel | pdf | student_pdf
                $table->text('reason');
                $table->unsignedInteger('student_count')->default(0);
                $table->string('filters_summary', 500)->nullable();
                $table->json('student_ids')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamps();

                $table->index(['university_id', 'created_at']);
                $table->index('export_type');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('university_export_logs');
    }
};
