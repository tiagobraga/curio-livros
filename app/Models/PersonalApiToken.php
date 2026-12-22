<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable(['user_id', 'name', 'token', 'last_used_at', 'expires_at'])]
class PersonalApiToken extends Model
{
    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Issue a new random bearer token, storing only its SHA-256 hash.
     *
     * @return array{plain_text_token: string, model: self}
     */
    public static function issueFor(User $user, string $name = 'mobile'): array
    {
        $plain = Str::random(48);
        $hashed = hash('sha256', $plain);

        $model = static::create([
            'user_id' => $user->id,
            'name' => mb_substr($name, 0, 100),
            'token' => $hashed,
        ]);

        return [
            'plain_text_token' => $plain,
            'model' => $model,
        ];
    }

    public static function findByPlainToken(string $plain): ?self
    {
        if (trim($plain) === '') {
            return null;
        }

        $record = static::with('user')
            ->where('token', hash('sha256', $plain))
            ->first();

        if (!$record) {
            return null;
        }

        if ($record->expires_at && $record->expires_at->isPast()) {
            return null;
        }

        return $record;
    }
}
