<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class OrderReview extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'customer_id',
        'product_rating',
        'store_rating',
        'comment',
        'attachment',
        'is_visible',
    ];

    protected static function booted(): void
    {
        static::deleted(function (OrderReview $review): void {
            if ($review->attachment) {
                Storage::disk('public')->delete($review->attachment);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'product_rating' => 'integer',
            'store_rating' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function attachmentType(): ?string
    {
        if (! $this->attachment) {
            return null;
        }

        return in_array(strtolower(pathinfo($this->attachment, PATHINFO_EXTENSION)), ['mp4', 'mov', 'webm'], true)
            ? 'video'
            : 'image';
    }

    public function attachmentUrl(): ?string
    {
        return filled($this->attachment) ? Storage::disk('public')->url($this->attachment) : null;
    }
}
