<?php

namespace App\Models;

use App\Models\Traits\SoftDeletesWithUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class City extends Model
{
    use HasFactory, HasTranslations,  SoftDeletes, SoftDeletesWithUser;

    protected $fillable = [
        'country_id',
        'name',
        'code',
        'is_active',
        'deleted_by', 'shipping_cost', 'disable_cod',
    ];

    public array $translatable = ['name'];

    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    public function areas()
    {
        return $this->hasMany(Area::class);
    }

    public function coversArea(int $areaId): bool
    {
        return $this->areas()->whereKey($areaId)->where('is_active', true)->exists();
    }
}
