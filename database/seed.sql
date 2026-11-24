USE `app_db`;

-- Seed for novinky
INSERT INTO `novinky` (`uid`, `title`, `subtitle`, `content`, `prilohy`, `timestamp`)
VALUES
  ('c1a9c39e-4b62-4f10-9b6d-88b502476d01', 'Otevření nového pavilonu', 'Přijďte se podívat na nová zvířata', 'Dnes jsme slavnostně otevřeli nový pavilon s moderním zázemím pro exotická zvířata.', '["/docs/program.pdf", "https://example.com/mapa.jpg"]', '2026-11-10 10:00:00'),
  ('c1a9c39e-4b62-4f10-9b6d-88b502476d02', 'Vánoční sbírka pro útulek', 'Pomozte nám nakoupit krmivo na zimu', 'Spouštíme tradiční předvánoční sbírku krmiva a dek pro opuštěné pejsky a kočičky.', NULL, '2026-11-09 14:30:00')
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

-- Seed for zvirata
INSERT INTO `zvirata` (`uid`, `name`, `content`, `price`, `image`, `datum_pridani`, `stav`)
VALUES
  ('d2b8d40f-5c73-4021-ac7e-99c613587e01', 'Blesk (Border Kolie)', 'Mladý, aktivní a velmi hravý pejsek hledá milující rodinu s velkou zahradou.', 4500.00, 'https://images.unsplash.com/photo-1517849845537-4d257902454a', '2026-11-08 09:15:00', 'available'),
  ('d2b8d40f-5c73-4021-ac7e-99c613587e02', 'Micka (Kočka domácí)', 'Klidná kastrovaná kočička, zvyklá v bytě, velmi mazlivá.', 800.00, 'https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba', '2026-11-07 11:20:00', 'reserved')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);
