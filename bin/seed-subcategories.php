<?php
/**
 * Seed awal subkategori dari katalog yang sudah ada.
 *
 * Dipakai sekali saat menyiapkan staging / situs baru: setiap produk yang
 * dikenal dipetakan ke satu subkategori (nama aplikasi/brand), lalu produk
 * dihubungkan ke subkategori itu. Idempoten:
 *  - subkategori yang sudah ada tidak ditimpa (INSERT OR IGNORE),
 *  - produk yang sudah punya subkategori tidak diubah.
 *
 * Pemakaian:
 *   php bin/seed-subcategories.php
 * Setelah itu admin bebas menambah/mengubah/menghapus lewat panel admin.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

// product_id => [subkategori_id, nama tampil]
$map = [
    1   => ['chatgpt', 'ChatGPT'],
    2   => ['gemini', 'Gemini'],
    3   => ['canva', 'Canva'],
    4   => ['capcut', 'CapCut'],
    5   => ['dazzcam', 'Dazzcam'],
    6   => ['picsart', 'Picsart'],
    7   => ['meitu', 'Meitu'],
    8   => ['wink', 'Wink'],
    9   => ['remini', 'Remini'],
    10  => ['lightroom', 'Lightroom'],
    11  => ['vsco', 'VSCO'],
    12  => ['grammarly', 'Grammarly'],
    13  => ['microsoft-365', 'Microsoft 365'],
    14  => ['zoom', 'Zoom'],
    15  => ['scribd', 'Scribd'],
    16  => ['expressvpn', 'ExpressVPN'],
    17  => ['wattpad', 'Wattpad'],
    18  => ['nordvpn', 'NordVPN'],
    201 => ['roblox', 'Roblox'],
    202 => ['growtopia', 'Growtopia'],
    301 => ['joki-makalah', 'Makalah'],
    302 => ['joki-ppt', 'PPT'],
    303 => ['joki-office', 'Word/Excel'],
    304 => ['joki-it', 'Project IT'],
    305 => ['turnitin', 'Turnitin'],
    401 => ['netflix', 'Netflix'],
    402 => ['youtube', 'YouTube'],
    403 => ['viu', 'Viu'],
    404 => ['bstation', 'Bstation'],
    405 => ['wetv', 'WeTV'],
    406 => ['iqiyi', 'iQIYI'],
    407 => ['prime-video', 'Prime Video'],
    408 => ['youku', 'Youku'],
    409 => ['spotify', 'Spotify'],
    410 => ['mangotv', 'MangoTV'],
    411 => ['hbo-max', 'HBO Max'],
    412 => ['drakorid', 'DrakorID'],
    413 => ['loklok', 'Loklok'],
    414 => ['moviebox', 'Moviebox'],
    415 => ['gagaoolala', 'GagaOOLala'],
    416 => ['viki', 'Viki'],
    417 => ['crunchyroll', 'Crunchyroll'],
    418 => ['vidio', 'Vidio'],
    501 => ['ganci-akrilik', 'Ganci Akrilik'],
    502 => ['fotostrip', 'Fotostrip'],
];

$ins = db()->prepare(
    'INSERT OR IGNORE INTO subcategories (id, category_id, name, emoji, sort, is_open)
     VALUES (?, ?, ?, ?, ?, 1)'
);
$catOf = db()->prepare('SELECT category_id FROM products WHERE id = ?');
$link = db()->prepare(
    "UPDATE products SET subcategory_id = ? WHERE id = ? AND (subcategory_id IS NULL OR subcategory_id = '')"
);

$sortByCat = [];
$created = 0;
$linked = 0;
$missing = [];

db()->beginTransaction();
try {
    foreach ($map as $pid => [$sid, $name]) {
        $catOf->execute([$pid]);
        $catId = $catOf->fetchColumn();
        if ($catId === false) {
            $missing[] = $pid;
            continue;
        }
        $sortByCat[$catId] = ($sortByCat[$catId] ?? 0) + 10;
        $ins->execute([$sid, $catId, $name, '', $sortByCat[$catId]]);
        $created += $ins->rowCount();
        $link->execute([$sid, $pid]);
        $linked += $link->rowCount();
    }
    db()->commit();
} catch (Throwable $ex) {
    db()->rollBack();
    fwrite(STDERR, "Seed subkategori gagal: {$ex->getMessage()}\n");
    exit(1);
}

echo "Subkategori baru: {$created}\n";
echo "Produk dihubungkan: {$linked}\n";
if ($missing) {
    echo 'Produk tidak ditemukan (dilewati): ' . implode(', ', $missing) . "\n";
}
echo 'Total subkategori: ' . count(subcategories_all()) . "\n";
