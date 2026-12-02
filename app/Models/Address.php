<?php

namespace App\Models;

use App\Enums\AddressTypes;
use App\Models\Traits\SoftDeletesWithUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Address extends Model
{
    use HasFactory, SoftDeletes, SoftDeletesWithUser;

    protected $fillable = [
        'customer_id',
        'country_id',
        'city_id',
        'area_id',
        'street_name',
        'building_name',
        'apartment_number',
        'floor_number',
        'notes',
        'is_default',
        'national_address',
        'address_type',
        'lat',
        'lng',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'address_type' => AddressTypes::class,
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function area()
    {
        return $this->belongsTo(Area::class);
    }
}
