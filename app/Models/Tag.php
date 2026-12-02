<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Tag extends Model
{
    use HasFactory, HasTranslations;

    protected $fillable = [
        'name',
        'slug',
        'text_color',
        'background_color',
        'is_active',
        'deleted_by',
    ];

    public array $translatable = ['name'];

    public function products()
    {
        return $this->belongsToMany(Product::class, 'product_tags');
    }
}
