<?php

namespace Database\Seeders;

use App\Models\Airport;
use Illuminate\Database\Seeder;

class AirportSeeder extends Seeder
{
    public function run(): void
    {
        $airports = [
            ['MNL', 'Ninoy Aquino International Airport', 'Manila', false],
            ['CRK', 'Clark International Airport', 'Clark', false],
            ['CEB', 'Mactan–Cebu International Airport', 'Cebu', true],
            ['DVO', 'Francisco Bangoy International Airport', 'Davao', true],
            ['ILO', 'Iloilo International Airport', 'Iloilo', false],
            ['BCD', 'Bacolod–Silay Airport', 'Bacolod', false],
            ['KLO', 'Kalibo International Airport', 'Kalibo', false],
            ['MPH', 'Godofredo P. Ramos Airport', 'Caticlan (Boracay)', true],
            ['PPS', 'Puerto Princesa International Airport', 'Puerto Princesa', true],
            ['TAG', 'Bohol–Panglao International Airport', 'Bohol', true],
            ['IAO', 'Sayak Airport', 'Siargao', true],
            ['CGY', 'Laguindingan Airport', 'Cagayan de Oro', false],
            ['GES', 'General Santos International Airport', 'General Santos', false],
            ['ZAM', 'Zamboanga International Airport', 'Zamboanga', false],
            ['TAC', 'Daniel Z. Romualdez Airport', 'Tacloban', false],
            ['LAO', 'Laoag International Airport', 'Laoag', false],
        ];

        foreach ($airports as [$code, $name, $city, $featured]) {
            Airport::updateOrCreate(['code' => $code], [
                'name' => $name,
                'city' => $city,
                'country' => 'Philippines',
                'is_featured' => $featured,
                'is_active' => true,
            ]);
        }
    }
}
