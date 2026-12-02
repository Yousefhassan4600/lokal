<?php

namespace App\Models;

use App\Models\Traits\SoftDeletesWithUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Brand extends Model
{
    use HasFactory, HasTranslations, SoftDeletes, SoftDeletesWithUser;

    protected $fillable = [
        'name',
        'slug',
        'image',
        'is_active',
        'is_best',
        'deleted_by',
    ];

    public array $translatable = ['name'];

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
