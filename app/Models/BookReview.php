<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BookReview extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'central_item_id',
        'rating',
        'comment',
    ];

    /**
     * Get the user who left the review.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the central item (book) related to this review.
     */
    public function centralItem()
    {
        return $this->belongsTo(CentralItem::class);
    }

    public function likes()
    {
        return $this->hasMany(ReviewLike::class);
    }

    public function comments()
    {
        return $this->hasMany(ReviewComment::class)->orderBy('created_at', 'asc');
    }

    public function isLikedBy(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return $this->relationLoaded('likes')
            ? $this->likes->contains('user_id', $user->id)
            : $this->likes()->where('user_id', $user->id)->exists();
    }
}
