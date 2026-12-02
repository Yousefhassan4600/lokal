<?php

namespace App\Models;

use App\Models\Traits\SoftDeletesWithUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Country extends Model
{
    use HasFactory, HasTranslations, SoftDeletes, SoftDeletesWithUser;

    protected $fillable = [
        'name',
        'code',
        'sort',
        'dial',
        'num_phone_digits',
        'flag',
        'is_active',
        'deleted_by',
    ];

    public array $translatable = ['name'];

    protected function casts(): array
    {
        return [
            'sort' => 'integer',
            'num_phone_digits' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }
}
