<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['local_copy_id', 'library_id', 'requester_id', 'status', 'message', 'response_note', 'responded_by', 'responded_at', 'loan_id'])]
class BorrowRequest extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    protected function casts(): array
    {
        return [
            'responded_at' => 'datetime',
        ];
    }

    public function localCopy()
    {
        return $this->belongsTo(LocalCopy::class);
    }

    public function library()
    {
        return $this->belongsTo(Library::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function responder()
    {
        return $this->belongsTo(User::class, 'responded_by');
    }

    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }
}
