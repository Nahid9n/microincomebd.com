<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Country;
use App\Models\Currency;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ReferenceSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['BDT', 'Bangladeshi Taka', '৳'], ['USD', 'US Dollar', '$'], ['EUR', 'Euro', '€']] as [$code, $name, $symbol]) {
            Currency::firstOrCreate(['code' => $code], ['name' => $name, 'symbol' => $symbol, 'exponent' => 2]);
        }

        // A starter list; admins can add more.
        $countries = [
            'BD' => ['Bangladesh', '+880'], 'IN' => ['India', '+91'], 'PK' => ['Pakistan', '+92'],
            'NP' => ['Nepal', '+977'], 'LK' => ['Sri Lanka', '+94'], 'PH' => ['Philippines', '+63'],
            'ID' => ['Indonesia', '+62'], 'MY' => ['Malaysia', '+60'], 'AE' => ['United Arab Emirates', '+971'],
            'SA' => ['Saudi Arabia', '+966'], 'GB' => ['United Kingdom', '+44'], 'US' => ['United States', '+1'],
            'CA' => ['Canada', '+1'], 'AU' => ['Australia', '+61'], 'DE' => ['Germany', '+49'],
            'FR' => ['France', '+33'], 'NG' => ['Nigeria', '+234'], 'EG' => ['Egypt', '+20'],
        ];
        foreach ($countries as $iso2 => [$name, $dial]) {
            Country::firstOrCreate(['iso2' => $iso2], ['name' => $name, 'dial_code' => $dial]);
        }

        $categories = [
            'Data Entry' => 'keyboard', 'App Testing' => 'smartphone', 'Website Testing' => 'monitor-check',
            'Surveys & Research' => 'clipboard-list', 'Writing & Translation' => 'languages',
            'Design Tasks' => 'pen-tool', 'Image Labelling' => 'tags',
        ];
        $sort = 0;
        foreach ($categories as $name => $icon) {
            Category::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'icon' => $icon, 'sort' => $sort++]);
        }
    }
}
