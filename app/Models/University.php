<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class University extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'university_code',
        'unique_code',
        'email',
        'phone',
        'password',
        'country',
        'address',
        'status',
        'password_reset_requested_at',
        'password_reset_notes',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'password_reset_requested_at' => 'datetime',
        ];
    }

    public function students()
    {
        return $this->hasMany(Student::class);
    }

    public function notifications()
    {
        return $this->hasMany(UniversityNotification::class);
    }

    public function exportLogs()
    {
        return $this->hasMany(UniversityExportLog::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
