<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['book_review_id', 'user_id', 'body'])]
class ReviewComment extends Model
{
    use SoftDeletes;

    public function review()
    {
        return $this->belongsTo(BookReview::class, 'book_review_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
