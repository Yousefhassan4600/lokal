<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Country;
use Illuminate\Database\Seeder;

class CitySeeder extends Seeder
{
    public function run(): void
    {
        $country = Country::where('code', 'EG')->firstOrFail();
        $rows = json_decode(file_get_contents(database_path('seeders/data/cities.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($rows as $row) {
            $code = 'EG-'.str_pad($row['id'], 2, '0', STR_PAD_LEFT);
            $city = City::withTrashed()->where('country_id', $country->id)->where(fn ($query) => $query->where('code', $code)->orWhere('name->en', $row['city_name_en'])->orWhere('name->ar', $row['city_name_ar']))->first() ?? new City;
            $city->fill(['country_id' => $country->id, 'code' => $code, 'name' => ['ar' => $row['city_name_ar'], 'en' => $row['city_name_en']], 'is_active' => true]);
            if ($city->trashed()) {
                $city->restore();
            }
            $city->save();
        }
    }
}
