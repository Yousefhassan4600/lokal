<?php

namespace App\Models;

use App\Models\Traits\SoftDeletesWithUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class OrderStatusType extends Model
{
    use HasFactory, HasTranslations, SoftDeletes, SoftDeletesWithUser;

    protected $fillable = [
        'name',
        'slug',
        'range',
        'sort',
        'is_active',
        'deleted_by',
    ];

    public array $translatable = ['name'];

    public function orderStatuses()
    {
        return $this->hasMany(OrderStatus::class);
    }
}
