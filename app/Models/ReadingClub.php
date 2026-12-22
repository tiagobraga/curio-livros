<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug', 'description', 'owner_id', 'visibility', 'current_book_id', 'current_book_deadline', 'invite_code'])]
class ReadingClub extends Model
{
    protected function casts(): array
    {
        return [
            'current_book_deadline' => 'date',
        ];
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function currentBook()
    {
        return $this->belongsTo(CentralItem::class, 'current_book_id');
    }

    public function members()
    {
        return $this->belongsToMany(User::class, 'reading_club_members')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function posts()
    {
        return $this->hasMany(ReadingClubPost::class)->latest();
    }

    public function isMember(?User $user): bool
    {
        if (!$user) {
            return false;
        }
        if ((int) $this->owner_id === (int) $user->id) {
            return true;
        }

        return $this->relationLoaded('members')
            ? $this->members->contains('id', $user->id)
            : $this->members()->where('users.id', $user->id)->exists();
    }

    public function isManager(?User $user): bool
    {
        if (!$user) {
            return false;
        }
        if ((int) $this->owner_id === (int) $user->id || $user->isCurator()) {
            return true;
        }

        $member = $this->relationLoaded('members')
            ? $this->members->firstWhere('id', $user->id)
            : $this->members()->where('users.id', $user->id)->first();

        return $member && in_array($member->pivot->role ?? '', ['owner', 'moderator'], true);
    }

    public static function generateUniqueSlug(string $name): string
    {
        $base = Str::of($name)->ascii()->lower()->slug('-')->value();
        if (strlen($base) < 3) {
            $base = 'clube';
        }
        $base = substr($base, 0, 50);
        $candidate = $base;
        $i = 1;

        while (static::where('slug', $candidate)->exists()) {
            $suffix = '-' . $i;
            $candidate = substr($base, 0, 60 - strlen($suffix)) . $suffix;
            $i++;
        }

        return $candidate;
    }

    public static function generateUniqueInviteCode(): string
    {
        do {
            $code = strtoupper(Str::random(8));
        } while (static::where('invite_code', $code)->exists());

        return $code;
    }
}
