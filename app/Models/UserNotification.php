<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'actor_id', 'type', 'title', 'body', 'url', 'read_at'])]
class UserNotification extends Model
{
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    public static function notify(
        int $recipientId,
        ?int $actorId,
        string $type,
        string $title,
        ?string $body = null,
        ?string $url = null
    ): ?self {
        if ($actorId !== null && $recipientId === $actorId) {
            return null;
        }

        return static::create([
            'user_id' => $recipientId,
            'actor_id' => $actorId,
            'type' => $type,
            'title' => mb_substr($title, 0, 160),
            'body' => $body !== null ? mb_substr($body, 0, 300) : null,
            'url' => $url !== null ? mb_substr($url, 0, 255) : null,
        ]);
    }
}
