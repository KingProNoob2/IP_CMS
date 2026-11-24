<?php

namespace Database\Seeders;

use App\Models\Novinka;
use Illuminate\Database\Seeder;

class NovinkySeeder extends Seeder
{
    /**
     * Seed sample news articles idempotently.
     */
    public function run(): void
    {
        $items = [
            [
                'uid' => 'c1a9c39e-4b62-4f10-9b6d-88b502476d01',
                'title' => 'Otevření nového pavilonu',
                'subtitle' => 'Přijďte se podívat na nová zvířata',
                'content' => 'Dnes jsme slavnostně otevřeli nový pavilon s moderním zázemím pro exotická zvířata.',
                'prilohy' => ['/docs/program.pdf', 'https://example.com/mapa.jpg'],
                'timestamp' => '2026-11-10 10:00:00',
            ],
            [
                'uid' => 'c1a9c39e-4b62-4f10-9b6d-88b502476d02',
                'title' => 'Vánoční sbírka pro útulek',
                'subtitle' => 'Pomozte nám nakoupit krmivo na zimu',
                'content' => 'Spouštíme tradiční předvánoční sbírku krmiva a dek pro opuštěné pejsky a kočičky.',
                'prilohy' => null,
                'timestamp' => '2026-11-09 14:30:00',
            ],
        ];

        foreach ($items as $item) {
            Novinka::firstOrCreate(['uid' => $item['uid']], $item);
        }
    }
}
