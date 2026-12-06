<?php

namespace Database\Seeders;

use App\Models\Airport;
use App\Services\RemoteImageFetcher;
use Illuminate\Database\Seeder;
use InvalidArgumentException;

/**
 * Downloads destination photos for airports that don't have one yet.
 *
 *   php artisan db:seed --class=AirportImageSeeder
 *
 * Photos are from Pexels (free to use, attribution not required: https://www.pexels.com/license/).
 * Each was checked to show the place it is attached to. Airports that already have a photo are skipped,
 * so admin uploads are never overwritten. Needs internet access and `php artisan storage:link`.
 */
class AirportImageSeeder extends Seeder
{
    /** IATA code => Pexels photo id (and file type). Page: https://www.pexels.com/photo/{id}/ */
    private const PHOTOS = [
        'MPH' => ['31773255', 'png'],  // Boracay White Beach at sunset, Malay, Aklan (Stephen Llevares)
        'TAG' => ['32156797', 'jpeg'], // Chocolate Hills, Bohol (Jon Discipulo)
        'CEB' => ['35994436', 'jpeg'], // Ferries at Cebu City port
        'DVO' => ['31034017', 'jpeg'], // Sunrise over the mountains of Davao City
        'IAO' => ['2807218', 'jpeg'],  // Surfer on the reef, Siargao
        'PPS' => ['12487047', 'jpeg'], // White-sand beach, Puerto Princesa
        'MNL' => ['12166217', 'jpeg'], // Metro Manila skyline at night
        'TAC' => ['12416435', 'jpeg'], // San Juanico Bridge, Leyte
        'LAO' => ['30976729', 'jpeg'], // Sunset over the Ilocos coast
        'KLO' => ['28256589', 'jpeg'], // Outrigger boats on a Kalibo beach
        'ZAM' => ['2846719', 'jpeg'],  // Sandbar beach, Zamboanga
    ];

    public function run(RemoteImageFetcher $fetcher): void
    {
        foreach (self::PHOTOS as $code => [$id, $ext]) {
            $airport = Airport::where('code', $code)->first();
            if (! $airport || $airport->image_path) {
                continue;
            }

            $url = "https://images.pexels.com/photos/{$id}/pexels-photo-{$id}.{$ext}?auto=compress&cs=tinysrgb&w=1200";

            try {
                $airport->update(['image_path' => $fetcher->store($url, 'airports')]);
                $this->command?->info("{$code}: photo added");
            } catch (InvalidArgumentException $e) {
                $this->command?->warn("{$code}: skipped ({$e->getMessage()})");
            }
        }
    }
}
