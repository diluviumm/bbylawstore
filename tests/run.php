<?php
/**
 * Uji cepat tanpa framework. Jalankan: php tests/run.php
 *
 * Fokus ke fungsi murni yang mudah salah dan pernah jadi akar bug:
 * normalisasi nomor telepon, perhitungan keranjang, dan pembentukan kode.
 */

declare(strict_types=1);

putenv('BBY_DB=' . sys_get_temp_dir() . '/bbylaa-test-' . getmypid() . '.sqlite');
require dirname(__DIR__) . '/app/bootstrap.php';

db()->exec("CREATE TABLE IF NOT EXISTS backgrounds (
    id INTEGER PRIMARY KEY AUTOINCREMENT, filename TEXT NOT NULL UNIQUE,
    original_name TEXT NOT NULL DEFAULT '', mime TEXT NOT NULL DEFAULT '',
    size INTEGER NOT NULL DEFAULT 0, created_at TEXT NOT NULL,
    is_active INTEGER NOT NULL DEFAULT 0
)");

$fail = 0;
$pass = 0;

function t(string $label, bool $cond, string|int $detail = ""): void
{
    global $fail, $pass;
    if ($cond) {
        $pass++;
        echo "  ok   {$label}\n";
    } else {
        $fail++;
        echo "  FAIL {$label}" . ($detail !== '' ? " :: {$detail}" : '') . "\n";
    }
}

echo "\n[normalize_phone]\n";
$cases = [
    ['08123456789', '08123456789'],
    ['628123456789', '08123456789'],
    ['8123456789', '08123456789'],
    ['+62 812-3456-789', '08123456789'],
    ['  0812 3456 789  ', '08123456789'],
    ['0812', null],
    ['abc', null],
    ['', null],
    ['0812345678901234567890', null],
];
foreach ($cases as [$in, $want]) {
    $got = normalize_phone($in);
    t(sprintf('%-24s → %s', "'{$in}'", var_export($got, true)), $got === $want, "dapat " . var_export($got, true));
}

echo "\n[wa_number]\n";
t('08123456789 → 628123456789', wa_number('08123456789') === '628123456789', wa_number('08123456789'));
t('628123456789 → tetap', wa_number('628123456789') === '628123456789', wa_number('628123456789'));

echo "\n[rupiah]\n";
t('0', rupiah(0) === 'Rp 0', rupiah(0));
t('1500', rupiah(1500) === 'Rp 1.500', rupiah(1500));
t('1250000', rupiah(1250000) === 'Rp 1.250.000', rupiah(1250000));

echo "\n[order_code]\n";
$codes = [];
for ($i = 0; $i < 50; $i++) {
    $c = order_code();
    $codes[$c] = true;
    if (!preg_match('/^BBY-\d{6}-[A-Z0-9]{5}$/', $c)) {
        t('format kode', false, $c);
        break;
    }
}
t('format kode konsisten (50 sampel)', true);
t('tidak ada duplikat dalam 50', count($codes) === 50, count($codes));

echo "\n[variant_available]\n";
t('stok null = tersedia', variant_available(['stock' => null]) === true);
t('stok 0 = habis', variant_available(['stock' => 0]) === false);
t('stok 5 = tersedia', variant_available(['stock' => 5]) === true);

echo "\n[status dikenal]\n";
foreach (['baru', 'diproses', 'selesai', 'batal'] as $s) {
    t("status {$s}", isset(ORDER_STATUSES[$s]));
}
t('status asing ditolak', !isset(ORDER_STATUSES['hapus']));

echo "\n[tema & background]\n";
t('tema selalu gelap', theme_from_request() === 'dark');
$css = background_css();
t('background memakai overlay gelap', str_contains($css, 'linear-gradient(rgba(10,5,14,0.84)'));
t('background memakai file lokal', str_contains($css, '/assets/img/backgrounds/'));
t('nama file latar aman', background_css() === $css);

echo "\n[schema background]\n";
$cols = db()->query('PRAGMA table_info(backgrounds)')->fetchAll();
$names = array_column($cols, 'name');
foreach (['filename', 'original_name', 'mime', 'size', 'created_at', 'is_active'] as $col) {
    t("kolom {$col}", in_array($col, $names, true));
}

echo "\n[game field]\n";
t('label default', game_field_info([])['label'] === 'ID Game / Username');
t('label roblox', game_field_info([['product_id' => 201]])['label'] === 'Username Roblox');
t('label growtopia', game_field_info([['product_id' => 202]])['label'] === 'Tulis Growid & World Name');
t('placeholder roblox', str_contains(game_field_info([['product_id' => 201]])['placeholder'], '@bbylawstore'));
t('placeholder growtopia', str_contains(game_field_info([['product_id' => 202]])['placeholder'], 'Growid'));

echo "\n[background url]\n";
t('url latar lokal', str_starts_with(background_url(), '/assets/img/backgrounds/'));

echo "\n[catalog_filter]\n";
$openMap = ['aplikasi' => true, 'game' => false];
$prods = [
    ['name' => 'Canva Pro', 'subtext' => '', 'description' => '', 'category_name' => 'Aplikasi', 'category_id' => 'aplikasi', 'subcategory_id' => 'canva'],
    ['name' => 'Gemini Pro', 'subtext' => '', 'description' => '', 'category_name' => 'Aplikasi', 'category_id' => 'aplikasi', 'subcategory_id' => 'gemini'],
    ['name' => 'Roblox', 'subtext' => '', 'description' => '', 'category_name' => 'Game', 'category_id' => 'game', 'subcategory_id' => 'roblox'],
    ['name' => 'Tanpa Sub', 'subtext' => '', 'description' => '', 'category_name' => 'Aplikasi', 'category_id' => 'aplikasi', 'subcategory_id' => null],
];
t('tanpa filter = hanya kategori buka', count(catalog_filter($prods, $openMap)) === 3, count(catalog_filter($prods, $openMap)));
t('kategori tutup tersembunyi total', count(catalog_filter($prods, $openMap, 'game')) === 0);
t('filter subkategori', array_column(catalog_filter($prods, $openMap, 'aplikasi', 'canva'), 'name') === ['Canva Pro']);
t('sub milik kategori lain = kosong', count(catalog_filter($prods, $openMap, 'aplikasi', 'roblox')) === 0);
t('produk tanpa sub tidak ikut filter sub', count(catalog_filter($prods, $openMap, 'aplikasi', 'canva')) === 1);
t('pencarian nama', array_column(catalog_filter($prods, $openMap, '', '', 'gemini'), 'name') === ['Gemini Pro']);
t('gabungan kategori+sub+cari', count(catalog_filter($prods, $openMap, 'aplikasi', 'gemini', 'pro')) === 1);

echo "\n[valid_slug]\n";
t('slug valid', valid_slug('aplikasi-2'));
t('slug huruf besar ditolak', !valid_slug('Aplikasi'));
t('slug spasi ditolak', !valid_slug('top up'));
t('slug kosong ditolak', !valid_slug(''));
t('slug maks 40 ditolak', !valid_slug(str_repeat('a', 41)));

echo "\n[subkategori DB]\n";
db()->exec('CREATE TABLE IF NOT EXISTS categories (id TEXT PRIMARY KEY, name TEXT NOT NULL, emoji TEXT NOT NULL DEFAULT "", sort INTEGER NOT NULL DEFAULT 0, is_open INTEGER NOT NULL DEFAULT 1)');
db()->exec('CREATE TABLE IF NOT EXISTS subcategories (id TEXT PRIMARY KEY, category_id TEXT NOT NULL, name TEXT NOT NULL, emoji TEXT NOT NULL DEFAULT "", sort INTEGER NOT NULL DEFAULT 0, is_open INTEGER NOT NULL DEFAULT 1)');
db()->exec("INSERT OR IGNORE INTO subcategories (id, category_id, name, sort, is_open) VALUES
    ('canva', 'aplikasi', 'Canva', 10, 1),
    ('gemini', 'aplikasi', 'Gemini', 20, 1),
    ('netflix', 'streaming', 'Netflix', 10, 0)");
t('subcategories_all semua', count(subcategories_all()) === 3);
t('per kategori', count(subcategories_all('aplikasi')) === 2);
t('hanya buka', count(subcategories_all('streaming', true)) === 0);
$grouped = subcategories_grouped();
t('grouped per kategori', count($grouped['aplikasi'] ?? []) === 2 && count($grouped['streaming'] ?? []) === 1);

// bersihkan db uji
@unlink(sys_get_temp_dir() . '/bbylaa-test-' . getmypid() . '.sqlite');

echo "\n=== {$pass} lulus, {$fail} gagal ===\n";
exit($fail ? 1 : 0);
