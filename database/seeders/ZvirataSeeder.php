<?php

namespace Database\Seeders;

use App\Models\Zvire;
use Illuminate\Database\Seeder;

class ZvirataSeeder extends Seeder
{
    /**
     * Seed sample animal listings idempotently.
     */
    public function run(): void
    {
        $items = [
            [
                'uid' => 'd2b8d40f-5c73-4021-ac7e-99c613587e01',
                'name' => 'Blesk (Border Kolie)',
                'content' => 'Mladý, aktivní a velmi hravý pejsek hledá milující rodinu s velkou zahradou.',
                'price' => 4500.00,
                'image' => 'https://images.unsplash.com/photo-1517849845537-4d257902454a',
                'datum_pridani' => '2026-11-08 09:15:00',
                'stav' => 'available',
            ],
            [
                'uid' => 'd2b8d40f-5c73-4021-ac7e-99c613587e02',
                'name' => 'Micka (Kočka domácí)',
                'content' => 'Klidná kastrovaná kočička, zvyklá v bytě, velmi mazlivá.',
                'price' => 800.00,
                'image' => 'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba',
                'datum_pridani' => '2026-11-07 11:20:00',
                'stav' => 'reserved',
            ],
            [
                'uid' => 'd2b8d40f-5c73-4021-ac7e-99c613587e03',
                'name' => 'Max (Německý ovčák)',
                'content' => 'Věrný hlídač s výborným výcvikem, vhodný i k dětem.',
                'price' => 6000.00,
                'image' => 'https://images.unsplash.com/photo-1589941013453-ec89f33b5e95',
                'datum_pridani' => '2026-11-05 16:45:00',
                'stav' => 'sold',
            ],
        ];

        foreach ($items as $item) {
            Zvire::firstOrCreate(['uid' => $item['uid']], $item);
        }
    }
}
