<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\City;
use App\Models\Country;
use Illuminate\Database\Seeder;

class AreaSeeder extends Seeder
{
    public function run(): void
    {
        $country = Country::where('code', 'EG')->firstOrFail();
        $cities = City::where('country_id', $country->id)->pluck('id', 'code');
        $rows = json_decode(file_get_contents(database_path('seeders/data/areas.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($rows as $row) {
            $cityId = $cities['EG-'.str_pad($row['city_id'], 2, '0', STR_PAD_LEFT)] ?? throw new \RuntimeException('Unknown Egyptian city for area '.$row['id']);
            $code = 'EG-AREA-'.$row['id'];
            $area = Area::withTrashed()->where('city_id', $cityId)->where(fn ($query) => $query->where('code', $code)->orWhere('name->en', $row['area_name_en'])->orWhere('name->ar', $row['area_name_ar']))->first() ?? new Area;
            $area->fill(['city_id' => $cityId, 'code' => $code, 'name' => ['ar' => $row['area_name_ar'], 'en' => $row['area_name_en']], 'is_active' => true]);
            if ($area->trashed()) {
                $area->restore();
            }
            $area->save();
        }
    }
}
