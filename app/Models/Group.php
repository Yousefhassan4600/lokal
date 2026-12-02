<?php

namespace App\Models;

use App\Models\Traits\SoftDeletesWithUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Group extends Model
{
    use HasFactory, HasTranslations, SoftDeletes, SoftDeletesWithUser;

    protected $fillable = [
        'name',
        'slug',
        'type',
        'is_active',
        'is_home_screen',
        'deleted_by',
    ];

    public array $translatable = ['name'];

    public function products()
    {
        return $this->belongsToMany(Product::class, 'product_groups')->withTimestamps();
    }
}
