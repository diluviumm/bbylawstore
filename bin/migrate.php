<?php
/**
 * Migrasi skema untuk database yang sudah berisi data (staging/produksi).
 *
 * Hanya menambah struktur baru secara idempoten; TIDAK menyeed ulang katalog
 * dan TIDAK menghapus apa pun. Berbeda dari bin/install.php yang dipakai untuk
 * instalasi baru.
 *
 * Pemakaian:
 *   php bin/migrate.php
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$applied = bby_migrate(db());

if (!$applied) {
    echo "Tidak ada migrasi baru. Skema sudah mutakhir.\n";
    exit(0);
}

echo 'Migrasi diterapkan: ' . implode(', ', $applied) . "\n";
echo 'Database: ' . env('BBY_DB', BBY_DATA . '/bbylaa.sqlite') . "\n";
