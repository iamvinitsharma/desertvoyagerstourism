<?php

namespace Database\Seeders;

use App\Models\TransferRoute;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

/**
 * Desert Voyagers Tourism Rate Sheet 2025-26 (one-way prices in AED, per vehicle).
 * Routes not on the sheet keep "Request a quote". All figures stay editable in the admin
 * (Transportation › Routes & prices, and Vehicles › Chauffeur rates).
 */
class TransferRateSeeder extends Seeder
{
    /** Route => [from, to, duration] */
    private const ROUTES = [
        'city-apt'   => ['Abu Dhabi City', 'Zayed International Airport (AUH)', 'about 30 min'],
        'apt-city'   => ['Zayed International Airport (AUH)', 'Abu Dhabi City', 'about 30 min'],
        'city'       => ['Abu Dhabi City', 'Abu Dhabi City (within the city)', 'up to 30 min'],
        'wathba'     => ['Abu Dhabi City', 'Al Wathba', 'about 40 min'],
        'khatim'     => ['Abu Dhabi City', 'Al Khatim / Al Khazna', 'about 50 min'],
        'alain'      => ['Abu Dhabi', 'Al Ain', 'about 1h 45m'],
        'sarab'      => ['Abu Dhabi', 'Qasr Al Sarab', 'about 2h 30m'],
        'dubai'      => ['Abu Dhabi', 'Dubai', 'about 1h 30m'],
        'sharjah'    => ['Abu Dhabi', 'Sharjah', 'about 2h'],
        'ajman'      => ['Abu Dhabi', 'Ajman', 'about 2h 15m'],
        'uaq'        => ['Abu Dhabi', 'Umm Al Quwain', 'about 2h 30m'],
        'fujairah'   => ['Abu Dhabi', 'Fujairah', 'about 3h'],
        'rak'        => ['Abu Dhabi', 'Ras Al Khaimah', 'about 3h'],
    ];

    /**
     * Vehicle slug => one-way prices in route order above, then half day (5 h), full day (10 h) Abu Dhabi,
     * full day (10 h) Dubai and extra hour.
     */
    private const RATES = [
        'seven-seater'                => [100, 140, 100, 175, 250, 300, 500, 300, 350, 375, 400, 500, 500, 'half' => 325, 'full' => 550, 'dxb' => 600, 'extra' => 50],
        'executive-sedan-lexus'       => [125, 150, 125, 200, 270, 350, 600, 350, 400, 425, 450, 600, 600, 'half' => 350, 'full' => 600, 'dxb' => 700, 'extra' => 50],
        'mercedes-v-class'            => [250, 250, 250, 350, 450, 500, 850, 500, 600, 650, 700, 850, 850, 'half' => 500, 'full' => 1000, 'dxb' => 1200, 'extra' => 100],
        'kia-carnival'                => [125, 170, 125, 200, 270, 350, 600, 350, 400, 425, 450, 650, 650, 'half' => 350, 'full' => 600, 'dxb' => 650, 'extra' => 50],
        'toyota-hiace'                => [140, 175, 140, 200, 275, 400, 700, 400, 450, 475, 500, 700, 700, 'half' => 350, 'full' => 600, 'dxb' => 650, 'extra' => 60],
        'toyota-coaster'              => [250, 500, 250, 350, 400, 600, 900, 600, 700, 750, 800, 900, 900, 'half' => 450, 'full' => 700, 'dxb' => 850, 'extra' => 75],
        'luxury-bus-30-35-seater'     => [500, 800, 500, 700, 750, 800, 1200, 900, 1000, 1050, 1100, 1200, 1200, 'half' => 600, 'full' => 1000, 'dxb' => 1100, 'extra' => 90],
        'luxury-coach-50-seater'      => [600, 900, 600, 750, 800, 900, 1400, 900, 1100, 1200, 1300, 1400, 1400, 'half' => 700, 'full' => 1200, 'dxb' => 1300, 'extra' => 100],
    ];

    public function run(): void
    {
        // The rate sheet's "7 seater" (Toyota Previa-type minivan) is not in the original fleet list
        Vehicle::firstOrCreate(['slug' => 'seven-seater'], [
            'name' => '7-Seater Minivan', 'vehicle_class' => 'Standard', 'seats' => 7, 'luggage' => 4,
            'description' => 'Comfortable 7-seater minivan for families and small groups.',
            'features' => ['Air conditioning', 'Professional chauffeur'], 'is_active' => true, 'sort_order' => 2,
        ]);

        $vehicles = Vehicle::whereIn('slug', array_keys(self::RATES))->pluck('id', 'slug');
        $keys = array_keys(self::ROUTES);

        foreach (self::RATES as $slug => $r) {
            Vehicle::where('slug', $slug)->update([
                'half_day_rate' => $r['half'], 'full_day_rate' => $r['full'],
                'full_day_dubai_rate' => $r['dxb'], 'extra_hour_rate' => $r['extra'],
            ]);
        }

        foreach ($keys as $i => $key) {
            [$from, $to, $duration] = self::ROUTES[$key];
            $route = TransferRoute::firstOrNew(['from_location' => $from, 'to_location' => $to]);
            // Keep vehicles priced in the admin that are not on the sheet; replace those that are
            $prices = collect($route->prices ?? [])->reject(fn ($p) => $vehicles->contains((int) ($p['vehicle_id'] ?? 0)));
            foreach (self::RATES as $slug => $r) {
                if (! isset($vehicles[$slug])) continue;
                $prices->push(['vehicle_id' => $vehicles[$slug], 'one_way' => $r[$i], 'round_trip' => null]);
            }
            $route->fill(['duration' => $route->duration ?: $duration, 'prices' => $prices->values()->all(), 'is_active' => true, 'sort_order' => $i])->save();
        }

        // Routes that are not on the rate sheet come after the priced ones
        TransferRoute::whereNotIn('id', TransferRoute::query()->get()->filter(fn ($r) => collect(self::ROUTES)->contains(fn ($x) => $x[0] === $r->from_location && $x[1] === $r->to_location))->pluck('id'))
            ->get()->each(fn ($r, $n) => $r->update(['sort_order' => 100 + $n]));
    }
}
