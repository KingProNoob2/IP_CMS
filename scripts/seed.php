<?php

require_once __DIR__ . '/../src/Autoloader.php';

use App\Repositories\NovinkyRepository;
use App\Repositories\ZvirataRepository;

echo "=== Seeding Database ===\n";

try {
    $novinkyRepo = new NovinkyRepository();
    $zvirataRepo = new ZvirataRepository();

    // 1. Seed Novinky (idempotent: check by uid)
    $sampleNovinky = [
        [
            'uid'       => 'c1a9c39e-4b62-4f10-9b6d-88b502476d01',
            'title'     => 'Otevření nového pavilonu',
            'subtitle'  => 'Přijďte se podívat na nová zvířata',
            'content'   => 'Dnes jsme slavnostně otevřeli nový pavilon s moderním zázemím pro exotická zvířata.',
            'prilohy'   => ['/docs/program.pdf', 'https://example.com/mapa.jpg'],
            'timestamp' => '2026-11-10 10:00:00',
        ],
        [
            'uid'       => 'c1a9c39e-4b62-4f10-9b6d-88b502476d02',
            'title'     => 'Vánoční sbírka pro útulek',
            'subtitle'  => 'Pomozte nám nakoupit krmivo na zimu',
            'content'   => 'Spouštíme tradiční předvánoční sbírku krmiva a dek pro opuštěné pejsky a kočičky.',
            'prilohy'   => null,
            'timestamp' => '2026-11-09 14:30:00',
        ],
    ];

    foreach ($sampleNovinky as $item) {
        if ($novinkyRepo->findByUid($item['uid'])) {
            echo " - Novinka {$item['uid']} already exists, skipping.\n";
            continue;
        }
        $novinkyRepo->create($item);
        echo " + Created Novinka: '{$item['title']}' ({$item['uid']})\n";
    }

    // 2. Seed Zvirata (idempotent: check by uid)
    $sampleZvirata = [
        [
            'uid'           => 'd2b8d40f-5c73-4021-ac7e-99c613587e01',
            'name'          => 'Blesk (Border Kolie)',
            'content'       => 'Mladý, aktivní a velmi hravý pejsek hledá milující rodinu s velkou zahradou.',
            'price'         => 4500.00,
            'image'         => 'https://images.unsplash.com/photo-1517849845537-4d257902454a',
            'datum_pridani' => '2026-11-08 09:15:00',
            'stav'          => 'available',
        ],
        [
            'uid'           => 'd2b8d40f-5c73-4021-ac7e-99c613587e02',
            'name'          => 'Micka (Kočka domácí)',
            'content'       => 'Klidná kastrovaná kočička, zvyklá v bytě, velmi mazlivá.',
            'price'         => 800.00,
            'image'         => 'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba',
            'datum_pridani' => '2026-11-07 11:20:00',
            'stav'          => 'reserved',
        ],
        [
            'uid'           => 'd2b8d40f-5c73-4021-ac7e-99c613587e03',
            'name'          => 'Max (Německý ovčák)',
            'content'       => 'Věrný hlídač s výborným výcvikem, vhodný i k dětem.',
            'price'         => 6000.00,
            'image'         => 'https://images.unsplash.com/photo-1589941013453-ec89f33b5e95',
            'datum_pridani' => '2026-11-05 16:45:00',
            'stav'          => 'sold',
        ],
    ];

    foreach ($sampleZvirata as $item) {
        if ($zvirataRepo->findByUid($item['uid'])) {
            echo " - Zvire {$item['uid']} already exists, skipping.\n";
            continue;
        }
        $zvirataRepo->create($item);
        echo " + Created Zvire: '{$item['name']}' ({$item['uid']})\n";
    }

    echo "Seeding completed successfully!\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Seeding failed: " . $e->getMessage() . "\n");
    exit(1);
}
