<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'central_item_id', 'status', 'source', 'source_note', 'finished_at'])]
class UserReading extends Model
{
    use HasFactory;

    public const STATUS_WANT_TO_READ = 'want_to_read';
    public const STATUS_READING = 'reading';
    public const STATUS_READ = 'read';

    public const SOURCE_BORROWED = 'borrowed';
    public const SOURCE_EXTERNAL_LIBRARY = 'external_library';
    public const SOURCE_DIGITAL = 'digital';
    public const SOURCE_OWN = 'own';
    public const SOURCE_OTHER = 'other';

    protected function casts(): array
    {
        return [
            'finished_at' => 'date',
        ];
    }

    /**
     * Human-readable labels for reading origins (safe to show publicly; source_note stays private).
     *
     * @return array<string, string>
     */
    public static function sourceLabels(): array
    {
        return [
            self::SOURCE_BORROWED => __('Emprestado'),
            self::SOURCE_EXTERNAL_LIBRARY => __('Biblioteca externa'),
            self::SOURCE_DIGITAL => __('Digital / E-book'),
            self::SOURCE_OWN => __('Meu exemplar'),
            self::SOURCE_OTHER => __('Outro'),
        ];
    }

    public function sourceLabel(): ?string
    {
        if (!$this->source) {
            return null;
        }

        return self::sourceLabels()[$this->source] ?? null;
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
