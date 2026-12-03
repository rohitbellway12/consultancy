<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UniversityExportLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'university_id',
        'export_type',
        'reason',
        'student_count',
        'filters_summary',
        'student_ids',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'student_ids' => 'array',
    ];

    public function university()
    {
        return $this->belongsTo(University::class);
    }

    /**
     * Auto-create the table if an environment has not executed pending migrations yet.
     */
    public static function ensureTableExists(): void
    {
        if (!Schema::hasTable('university_export_logs')) {
            Schema::create('university_export_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('university_id')->constrained('universities')->cascadeOnDelete();
                $table->string('export_type', 30);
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
}
