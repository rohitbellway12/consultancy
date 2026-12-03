<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class UniversityNotification extends Model
{
    use HasFactory;

    protected $fillable = [
        'university_id',
        'title',
        'message',
        'attachment_path',
        'is_read',
        'created_by',
    ];

    protected $casts = [
        'is_read' => 'boolean',
    ];

    public function university()
    {
        return $this->belongsTo(University::class);
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function scopeForUniversity($query, int $universityId)
    {
        return $query->where(function ($q) use ($universityId) {
            $q->where('university_id', $universityId)
              ->orWhereNull('university_id');
        });
    }

    public static function readBroadcastCacheKey(int $universityId): string
    {
        return "uni_read_broadcast_notifications_{$universityId}";
    }

    public static function readBroadcastIds(int $universityId): array
    {
        $ids = Cache::get(self::readBroadcastCacheKey($universityId), []);

        return is_array($ids) ? array_map('intval', $ids) : [];
    }

    public function isReadBy(int $universityId): bool
    {
        if ((int) $this->university_id === $universityId) {
            return (bool) $this->is_read;
        }

        if (is_null($this->university_id)) {
            return in_array((int) $this->id, self::readBroadcastIds($universityId), true);
        }

        return false;
    }

    public static function markAsReadFor(int $universityId, self $notification): void
    {
        if ((int) $notification->university_id === $universityId) {
            if (! $notification->is_read) {
                $notification->update(['is_read' => true]);
            }
            return;
        }

        if (is_null($notification->university_id)) {
            $readIds = self::readBroadcastIds($universityId);
            if (! in_array((int) $notification->id, $readIds, true)) {
                $readIds[] = (int) $notification->id;
                Cache::forever(self::readBroadcastCacheKey($universityId), $readIds);
            }
        }
    }

    public static function markAllAsReadFor(int $universityId): void
    {
        self::where('university_id', $universityId)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $broadcastIds = self::whereNull('university_id')->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (! empty($broadcastIds)) {
            $merged = array_values(array_unique(array_merge(self::readBroadcastIds($universityId), $broadcastIds)));
            Cache::forever(self::readBroadcastCacheKey($universityId), $merged);
        }
    }

    public static function unreadCountFor(int $universityId): int
    {
        $directUnread = self::where('university_id', $universityId)
            ->where('is_read', false)
            ->count();

        $readBroadcastIds = self::readBroadcastIds($universityId);
        $broadcastQuery = self::whereNull('university_id');
        if (! empty($readBroadcastIds)) {
            $broadcastQuery->whereNotIn('id', $readBroadcastIds);
        }

        return $directUnread + $broadcastQuery->count();
    }
}
