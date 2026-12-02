<?php

namespace App\Models;

use App\Models\Traits\SoftDeletesWithUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Option extends Model
{
    use HasFactory, HasTranslations, SoftDeletes, SoftDeletesWithUser;

    protected $fillable = [
        'name',
        'parent_id',
        'sort',
        'slug',
        'type',
        'value',
        'is_active',
        'deleted_by',
    ];

    public array $translatable = ['name'];

    public function children()
    {
        return $this->hasMany(Option::class, 'parent_id');
    }

    public function parent()
    {
        return $this->belongsTo(Option::class, 'parent_id');
    }
}
