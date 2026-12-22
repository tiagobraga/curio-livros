<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['book_review_id', 'user_id'])]
class ReviewLike extends Model
{
    public function review()
    {
        return $this->belongsTo(BookReview::class, 'book_review_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
