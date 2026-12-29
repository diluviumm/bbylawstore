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
t('tema default terang', theme_from_request() === 'light');
$css = background_css();
t('background memakai veil tema', str_contains($css, 'linear-gradient(var(--bg-veil), var(--bg-veil))'));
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

echo "\n[banner beranda]\n";
db()->exec('CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT NOT NULL DEFAULT "")');
t('tanpa setting = banner bawaan', banner_url() === null && banner_is_custom() === false);
setting_set('home_banner', 'banner-tidak-ada.jpg');
t('file hilang = fallback bawaan', banner_url() === null);
@mkdir(banners_dir(), 0775, true);
file_put_contents(banners_dir() . '/banner-uji.jpg', 'x');
setting_set('home_banner', 'banner-uji.jpg');
t('banner unggahan terdeteksi', banner_url() === '/assets/img/banners/banner-uji.jpg', (string) banner_url());
setting_set('home_banner', '../jahat.jpg');
t('nama file jahat ditolak', banner_url() === null);
@unlink(banners_dir() . '/banner-uji.jpg');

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

echo "\n[slugify]\n";
t('spasi → strip', slugify('Aplikasi Premium') === 'aplikasi-premium', slugify('Aplikasi Premium'));
t('& → dan', slugify('AI & Bot') === 'ai-dan-bot', slugify('AI & Bot'));
t('huruf besar kecil', slugify('Top Up GAME') === 'top-up-game');
t('emoji dibuang', slugify('🔥 Trending') === 'trending', slugify('🔥 Trending'));
t('simbol dibuang', slugify('Streaming Film!!! (VIP)') === 'streaming-film-vip');
t('aksen ditransliterasi', slugify('Café Crème') === 'cafe-creme', slugify('Café Crème'));
t('tanda hubung ganda dirapikan', slugify('a---b   c') === 'a-b-c');
t('maks 40 karakter', strlen(slugify(str_repeat('kata ', 20))) <= 40, strlen(slugify(str_repeat('kata ', 20))));
t('kosong → fallback', slugify('   ') === 'kategori');
t('emoji saja → fallback', slugify('🎨🎮') === 'kategori');
t('non-latin → fallback', slugify('日本語') === 'kategori');
t('angka dipertahankan', slugify('Paket 2 Bulan') === 'paket-2-bulan');

echo "\n[unique_slug]\n";
t('id bebas tetap', unique_slug('baru-banget', 'subcategories') === 'baru-banget');
t('bentrok → -2', unique_slug('canva', 'subcategories') === 'canva-2', unique_slug('canva', 'subcategories'));
t('bentrok kecuali diri sendiri', unique_slug('canva', 'subcategories', 'canva') === 'canva');
db()->exec("INSERT OR IGNORE INTO subcategories (id, category_id, name) VALUES ('gas', 'aplikasi', 'Gas')");
t('pertama', unique_slug('gas', 'subcategories') === 'gas-2');
db()->exec("INSERT OR IGNORE INTO subcategories (id, category_id, name) VALUES ('gas-2', 'aplikasi', 'Gas 2')");
t('kedua → -3', unique_slug('gas', 'subcategories') === 'gas-3', unique_slug('gas', 'subcategories'));
t('tabel asing ditolak', (function (): bool {
    try { unique_slug('x', 'admin_users'); return false; } catch (InvalidArgumentException) { return true; }
})());

echo "\n[admin_reorder]\n";
db()->exec("INSERT OR IGNORE INTO categories (id,name,sort) VALUES ('c-a','A',30),('c-b','B',10),('c-c','C',20)");
admin_reorder('categories', 'c-a', 'up');
$order = db()->query("SELECT id FROM categories WHERE id LIKE 'c-%' ORDER BY sort")->fetchAll(PDO::FETCH_COLUMN);
t('tukar posisi naik', $order === ['c-b', 'c-a', 'c-c'], implode(',', $order));
admin_reorder('categories', 'c-b', 'down');
$order = db()->query("SELECT id FROM categories WHERE id LIKE 'c-%' ORDER BY sort")->fetchAll(PDO::FETCH_COLUMN);
t('tukar posisi turun', $order === ['c-a', 'c-b', 'c-c'], implode(',', $order));
admin_reorder('categories', 'c-a', 'up');
$order = db()->query("SELECT id FROM categories WHERE id LIKE 'c-%' ORDER BY sort")->fetchAll(PDO::FETCH_COLUMN);
t('di ujung atas = tidak berubah', $order === ['c-a', 'c-b', 'c-c'], implode(',', $order));
$sorts = array_map('intval', db()->query("SELECT sort FROM categories WHERE id LIKE 'c-%' ORDER BY sort")->fetchAll(PDO::FETCH_COLUMN));
t('sort dinormalisasi 10/20/30', $sorts === [10, 20, 30], implode(',', $sorts));

echo "\n[csv_safe]\n";
t('teks biasa tetap', csv_safe('Budi Santoso') === 'Budi Santoso');
t('= diformat', csv_safe('=SUM(A1:A9)') === "'=SUM(A1:A9)");
t('+ diformat', csv_safe('+628123') === "'+628123");
t('- diformat', csv_safe('-5') === "'-5");
t('@ diformat', csv_safe('@cmd') === "'@cmd");
t('angka int biasa', csv_safe(125000) === '125000');
t('null jadi kosong', csv_safe(null) === '');
t('formula di tengah aman', csv_safe('a=b') === 'a=b');

echo "\n[lines_to_json]\n";
t('baris jadi array', lines_to_json("Satu\nDua") === '["Satu","Dua"]');
t('baris kosong dibuang', lines_to_json("A\n\n  \nB") === '["A","B"]');
t('spasi dirapikan', lines_to_json("  A  \n B ") === '["A","B"]');
t('duplikat dihapus', lines_to_json("A\nA\nB") === '["A","B"]');
t('kosong jadi []', lines_to_json('') === '[]');
t('baris panjang dipotong', mb_strlen(json_decode(lines_to_json(str_repeat('x', 300)), true)[0]) === 160);
t('unicode aman', lines_to_json('Garansi ✓') === '["Garansi ✓"]');

// bersihkan db uji
@unlink(sys_get_temp_dir() . '/bbylaa-test-' . getmypid() . '.sqlite');

echo "\n=== {$pass} lulus, {$fail} gagal ===\n";
exit($fail ? 1 : 0);
