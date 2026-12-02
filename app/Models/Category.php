<?php

namespace App\Models;

use App\Models\Traits\SoftDeletesWithUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Category extends Model
{
    use HasFactory, HasTranslations, SoftDeletes, SoftDeletesWithUser;

    protected $fillable = [
        'name',
        'parent_id',
        'sort',
        'slug',
        'image',
        'banner',
        'is_active',
        'is_best',
        'is_home_screen',
        'deleted_by',
    ];

    public array $translatable = ['name'];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort')->orderBy('id');
    }

    public function homeProducts()
    {
        if ($this->parent_id === null) {
            $childIds = $this->children()->pluck('id')->push($this->id)->toArray();

            return $this->belongsToMany(Product::class, 'product_categories')
                ->where(function ($query) use ($childIds) {
                    $query->whereIn('product_categories.category_id', $childIds);
                }, null, null, 'or')
                ->where('is_home_screen', true);
        } else {
            return $this->belongsToMany(Product::class, 'product_categories')->where('is_home_screen', true);
        }
    }

    public function products()
    {
        if ($this->parent_id === null) {
            $childIds = $this->children()->pluck('id')->push($this->id)->toArray();

            return $this->belongsToMany(Product::class, 'product_categories')
                ->where(function ($query) use ($childIds) {
                    $query->whereIn('product_categories.category_id', $childIds);
                }, null, null, 'or');
        } else {
            return $this->belongsToMany(Product::class, 'product_categories');
        }
    }
}
