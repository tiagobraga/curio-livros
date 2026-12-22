<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['reading_club_id', 'user_id', 'central_item_id', 'body', 'is_spoiler'])]
class ReadingClubPost extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_spoiler' => 'boolean',
        ];
    }

    public function club()
    {
        return $this->belongsTo(ReadingClub::class, 'reading_club_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function centralItem()
    {
        return $this->belongsTo(CentralItem::class);
    }
}
