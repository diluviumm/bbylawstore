<?php
/**
 * Bbylaa Store — bootstrap.
 *
 * Aplikasi ini menggantikan situs statis lama yang "menyimpan" pesanan dengan
 * fetch(mode:'no-cors') ke Google Apps Script. Endpoint itu mengembalikan 404
 * sehingga tidak ada pesanan yang pernah tersimpan, dan status buka/tutup menu
 * disimpan di localStorage (per-perangkat) sehingga admin dan pembeli melihat
 * keadaan berbeda.
 *
 * Sekarang: satu database SQLite milik server. Semua status, stok, pesanan,
 * dan akun admin hidup di sini — bukan di browser pengunjung.
 */

declare(strict_types=1);

define('BBY_ROOT', dirname(__DIR__));
define('BBY_APP', __DIR__);
define('BBY_DATA', BBY_ROOT . '/data');

const BBY_VERSION = '2.6.11';

// ---------------------------------------------------------------- environment
// .env.local menang atas .env (dipakai untuk pengembangan lokal).
foreach ([BBY_ROOT . '/.env.local', BBY_ROOT . '/.env'] as $envFile) {
    if (!is_file($envFile)) {
        continue;
    }
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k);
        $v = trim($v);
        if (strlen($v) > 1 && ($v[0] === '"' || $v[0] === "'") && $v[0] === $v[-1]) {
            $v = substr($v, 1, -1);
        }
        if (getenv($k) === false) {
            putenv("$k=$v");
            $_ENV[$k] = $v;
        }
    }
}

function env(string $key, ?string $default = null): ?string
{
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : $v;
}

// ------------------------------------------------------------------- database
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $path = env('BBY_DB', BBY_DATA . '/bbylaa.sqlite');
    $dir = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');

    return $pdo;
}

/**
 * Migrasi skema untuk database yang SUDAH berisi data.
 *
 * Berbeda dari bin/install.php (yang menyeed ulang katalog), fungsi ini hanya
 * menambah struktur baru secara idempoten dan tidak menyentuh isi tabel.
 * Dipakai bin/migrate.php; install.php juga memanggilnya untuk DB baru.
 * Mengembalikan daftar langkah yang baru diterapkan.
 */
function bby_migrate(PDO $pdo): array
{
    $applied = [];

    $tables = array_column($pdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(), 'name');

    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS subcategories (
    id          TEXT PRIMARY KEY,
    category_id TEXT NOT NULL,
    name        TEXT NOT NULL,
    emoji       TEXT NOT NULL DEFAULT '',
    sort        INTEGER NOT NULL DEFAULT 0,
    is_open     INTEGER NOT NULL DEFAULT 1
);
CREATE INDEX IF NOT EXISTS idx_subcats_category ON subcategories(category_id);
SQL);
    if (!in_array('subcategories', $tables, true)) {
        $applied[] = 'tabel subcategories';
    }

    $cols = array_column($pdo->query('PRAGMA table_info(products)')->fetchAll(), 'name');
    if ($cols && !in_array('subcategory_id', $cols, true)) {
        $pdo->exec('ALTER TABLE products ADD COLUMN subcategory_id TEXT');
        $applied[] = 'kolom products.subcategory_id';
    }

    // Navigasi katalog diatur admin (tiga baris):
    //  - nav_group: 'apk' (gabungan Semua APK), 'game', 'joki',
    //    'handmade', atau '' (tidak tampil di baris grup atas).
    //  - nav_sort: urutan tampil di baris grup atas / chip APK.
    // Kategori lama tanpa nilai: seed dari daftar bawaan owner.
    $cols = array_column($pdo->query('PRAGMA table_info(categories)')->fetchAll(), 'name');
    if ($cols && !in_array('nav_group', $cols, true)) {
        $pdo->exec("ALTER TABLE categories ADD COLUMN nav_group TEXT NOT NULL DEFAULT ''");
        $applied[] = 'kolom categories.nav_group';
    }
    if ($cols && !in_array('nav_sort', $cols, true)) {
        $pdo->exec('ALTER TABLE categories ADD COLUMN nav_sort INTEGER NOT NULL DEFAULT 0');
        $applied[] = 'kolom categories.nav_sort';
    }
    if ($cols) {
        $seed = [
            'ai' => ['apk', 20], 'streaming' => ['apk', 30],
            'design' => ['apk', 40], 'study' => ['apk', 50],
            'utility' => ['apk', 60], 'game' => ['game', 70],
            'joki' => ['joki', 80], 'handmade' => ['handmade', 90],
        ];
        $st = $pdo->prepare("UPDATE categories SET nav_group = ?, nav_sort = ? WHERE id = ? AND nav_group = ''");
        foreach ($seed as $cid => [$grp, $ns]) {
            $st->execute([$grp, $ns, $cid]);
        }
    }

    return $applied;
}

// ---------------------------------------------------------------------- utils
function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    $proto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
    return strtolower(trim(explode(',', $proto)[0])) === 'https';
}

/**
 * URL dasar untuk canonical/OG/sitemap.
 *
 * `Host` dikirim klien dan bisa dipalsukan; memakainya langsung membuat
 * tautan canonical menunjuk domain penyerang. Hanya host di BBY_ALLOWED_HOSTS
 * (dipisah koma) yang diterima; selain itu jatuh ke host kanonik.
 */
function base_url(): string
{
    $allowed = array_filter(array_map('trim', explode(',', (string) env(
        'BBY_ALLOWED_HOSTS',
        'bbylawstore.naygars.site,www.bbylawstore.naygars.site,localhost,127.0.0.1'
    ))));

    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $host = preg_replace('/:\d+$/', '', $host) ?? '';

    if ($host !== '' && in_array($host, $allowed, true)) {
        // Situs produksi hanya dilayani lewat HTTPS (HSTS aktif). Caddy menerima
        // HTTP dari edge, jadi X-Forwarded-Proto tidak selalu https; memaksa
        // https menghindari canonical/OG/sitemap mixed-content.
        $local = in_array($host, ['localhost', '127.0.0.1'], true);
        $scheme = (!$local || is_https()) ? 'https' : 'http';
        return $scheme . '://' . $host;
    }
    return 'https://' . ($allowed[0] ?? 'bbylawstore.naygars.site');
}

function rupiah(int|float|null $n): string
{
    return 'Rp ' . number_format((float) ($n ?? 0), 0, ',', '.');
}

/**
 * Cegah formula injection saat data (nama, catatan) diekspor ke CSV yang
 * dibuka di Excel/Sheets: nilai berawalan = + - @ TAB CR diberi kutip awal.
 */
function csv_safe(string|int|float|null $v): string
{
    $s = (string) ($v ?? '');
    return preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s;
}

/**
 * Ubah teks multi-baris (daftar fitur produk) menjadi JSON array string.
 * Baris kosong dibuang, duplikat dihapus, tiap baris maks 160 karakter.
 */
function lines_to_json(string $text): string
{
    $out = [];
    foreach (preg_split('/\R/u', $text) ?: [] as $line) {
        $line = mb_substr(trim($line), 0, 160);
        if ($line !== '') {
            $out[] = $line;
        }
    }
    return json_encode(array_values(array_unique($out)), JSON_UNESCAPED_UNICODE) ?: '[]';
}

require __DIR__ . '/views.php';
require __DIR__ . '/handlers.php';
require __DIR__ . '/pages.php';

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function redirect(string $to, int $status = 303): never
{
    header('Location: ' . $to, true, $status);
    exit;
}

function now(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('Asia/Makassar')))->format('Y-m-d H:i:s');
}

function setting(string $key, ?string $default = null): ?string
{
    $cache = settings_cache();
    $v = $cache[$key] ?? null;
    return ($v === null || $v === '') ? $default : $v;
}

/**
 * Cache pengaturan per-request. Dipanggil dengan array (termasuk kosong)
 * untuk memaksa muat ulang dari database — dipakai setting_set().
 */
function settings_cache(?array $reload = null): array
{
    static $cache = null;
    if ($reload !== null || $cache === null) {
        $cache = [];
        foreach (db()->query('SELECT key, value FROM settings') as $row) {
            $cache[$row['key']] = $row['value'];
        }
    }
    return $cache;
}

function setting_set(string $key, string $value): void
{
    $st = db()->prepare(
        'INSERT INTO settings (key, value) VALUES (?, ?)
         ON CONFLICT(key) DO UPDATE SET value = excluded.value'
    );
    $st->execute([$key, $value]);
    settings_cache([]);
}

// ---------------------------------------------------------------- background
function backgrounds_dir(): string
{
    return BBY_ROOT . '/public/assets/img/backgrounds';
}

function backgrounds_all(): array
{
    return db()->query('SELECT * FROM backgrounds ORDER BY is_active DESC, id DESC')->fetchAll();
}

function active_background(): ?array
{
    $row = db()->query('SELECT * FROM backgrounds WHERE is_active = 1 ORDER BY id DESC LIMIT 1')->fetch();
    return $row === false ? null : $row;
}

/** Apakah background polos (plain) sedang dipakai — tanpa gambar sama sekali.
 *  Membaca cache settings bila sudah termuat; tabel settings belum tentu
 *  ada di semua konteks (mis. harness test awal), jadi kegagalan baca
 *  diperlakukan sebagai "bukan polos" — sama seperti perilaku setting()
 *  lama sebelum fitur ini ada. */
function background_is_plain(): bool
{
    try {
        return setting('bg_plain', '') === '1';
    } catch (Throwable) {
        return false;
    }
}

/** URL aman dari berkas background aktif (dipakai juga oleh kartu produk). */
function background_url(): string
{
    $bg = active_background();
    $file = (string) ($bg['filename'] ?? 'bby-default.jpeg');
    if (!preg_match('/^[A-Za-z0-9._-]+$/', $file)) {
        $file = 'bby-default.jpeg';
    }
    return '/assets/img/backgrounds/' . rawurlencode($file);
}

/** Nilai CSS background-image: veil mengikuti tema di atas gambar aktif.
 *  Bila background polos dipilih admin, hanya veil (warna polos tema)
 *  yang dipakai — tanpa gambar sama sekali. */
function background_css(): string
{
    if (background_is_plain()) {
        return 'linear-gradient(var(--bg-veil), var(--bg-veil))';
    }
    $path = background_url();
    return 'linear-gradient(var(--bg-veil), var(--bg-veil)), url(\'' . $path . '\')';
}

// --------------------------------------------------------------------- banner
function banners_dir(): string
{
    return BBY_ROOT . '/public/assets/img/banners';
}

/** URL banner beranda unggahan admin, atau null bila masih memakai banner bawaan. */
function banner_url(): ?string
{
    $file = (string) setting('home_banner', '');
    if ($file !== '' && preg_match('/^[A-Za-z0-9._-]+$/', $file) && is_file(banners_dir() . '/' . $file)) {
        return '/assets/img/banners/' . rawurlencode($file);
    }
    return null;
}

function banner_is_custom(): bool
{
    return banner_url() !== null;
}

// ------------------------------------------------------------------- security
function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function ip_hash(): string
{
    return hash('sha256', client_ip() . '|' . (env('BBY_SALT', 'bbylaa') ?? 'bbylaa'));
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'secure'   => is_https(),
        'samesite' => 'Lax',
    ]);
    session_name('bbylaa_sid');
    session_start();
}

function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_ok(?string $token): bool
{
    start_session();
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

/** Throttle berbasis tabel: aman untuk beberapa proses PHP-FPM sekaligus. */
function throttle(string $bucket, int $max, int $windowSeconds): bool
{
    $key = $bucket . ':' . ip_hash();
    $pdo = db();
    $now = time();

    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT count, window_start FROM throttle WHERE key = ?');
        $st->execute([$key]);
        $row = $st->fetch();

        if (!$row || ($now - (int) $row['window_start']) >= $windowSeconds) {
            $pdo->prepare(
                'INSERT INTO throttle (key, count, window_start) VALUES (?, 1, ?)
                 ON CONFLICT(key) DO UPDATE SET count = 1, window_start = excluded.window_start'
            )->execute([$key, $now]);
            $pdo->commit();
            return true;
        }

        if ((int) $row['count'] >= $max) {
            $pdo->commit();
            return false;
        }

        $pdo->prepare('UPDATE throttle SET count = count + 1 WHERE key = ?')->execute([$key]);
        $pdo->commit();
        return true;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

function throttle_reset(string $bucket): void
{
    db()->prepare('DELETE FROM throttle WHERE key = ?')->execute([$bucket . ':' . ip_hash()]);
}

function admin_user(): ?array
{
    start_session();
    if (empty($_SESSION['admin_id'])) {
        return null;
    }
    $st = db()->prepare('SELECT id, username FROM admin_users WHERE id = ?');
    $st->execute([(int) $_SESSION['admin_id']]);
    $row = $st->fetch();
    if (!$row) {
        unset($_SESSION['admin_id']);
        return null;
    }
    return $row;
}

function require_admin(): array
{
    $u = admin_user();
    if (!$u) {
        redirect('/admin/login');
    }
    return $u;
}

function audit(string $action, string $detail = '', ?string $actor = null): void
{
    try {
        db()->prepare(
            'INSERT INTO audit_log (actor, action, detail, ip_hash, created_at) VALUES (?,?,?,?,?)'
        )->execute([$actor ?? (admin_user()['username'] ?? 'guest'), $action, $detail, ip_hash(), now()]);
    } catch (Throwable) {
        // Audit tidak boleh menggagalkan alur pesanan.
    }
}

function flash(string $type, string $message): void
{
    start_session();
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    start_session();
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// ------------------------------------------------------------------- katalog
function categories_all(bool $onlyOpen = false): array
{
    $sql = 'SELECT * FROM categories';
    if ($onlyOpen) {
        $sql .= ' WHERE is_open = 1';
    }
    $sql .= ' ORDER BY sort, id';
    return db()->query($sql)->fetchAll();
}

function category_map(): array
{
    static $map = null;
    if ($map === null) {
        $map = [];
        foreach (categories_all() as $c) {
            $map[$c['id']] = $c;
        }
    }
    return $map;
}

/**
 * Subkategori = bar kategori kedua di bawah bar utama (mis. "Aplikasi"
 * berisi Canva, Gemini, ...). Dikelola penuh dari panel admin.
 */
function subcategories_all(?string $categoryId = null, bool $onlyOpen = false): array
{
    $sql = 'SELECT * FROM subcategories';
    $where = [];
    $args = [];
    if ($categoryId !== null && $categoryId !== '') {
        $where[] = 'category_id = ?';
        $args[] = $categoryId;
    }
    if ($onlyOpen) {
        $where[] = 'is_open = 1';
    }
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY sort, id';
    $st = db()->prepare($sql);
    $st->execute($args);
    return $st->fetchAll();
}

function subcategory_map(): array
{
    static $map = null;
    if ($map === null) {
        $map = [];
        foreach (subcategories_all() as $s) {
            $map[$s['id']] = $s;
        }
    }
    return $map;
}

/** Subkategori dikelompokkan per kategori induk: [category_id => rows]. */
function subcategories_grouped(bool $onlyOpen = false): array
{
    $grouped = [];
    foreach (subcategories_all(null, $onlyOpen) as $s) {
        $grouped[$s['category_id']][] = $s;
    }
    return $grouped;
}

/** ID kategori/subkategori hanya huruf kecil, angka, tanda hubung. */
function valid_slug(string $s): bool
{
    return (bool) preg_match('/^[a-z0-9][a-z0-9-]{0,39}$/', $s);
}

/**
 * Ubah nama yang diketik pemilik toko menjadi ID yang aman untuk alamat
 * halaman: "Aplikasi Premium & Tools!" -> "aplikasi-premium-dan-tools".
 * Selalu menghasilkan sesuatu yang valid (fallback "kategori").
 */
function slugify(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = str_replace('&', ' dan ', $text);
    $text = strtr($text, [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ä' => 'a', 'ã' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'ñ' => 'n',
    ]);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim(substr(trim($text, '-'), 0, 40), '-');
    return $text !== '' ? $text : 'kategori';
}

/**
 * ID unik untuk tabel kategori/subkategori: "canva" -> "canva-2" -> ...
 * $table dibatasi whitelist karena nama tabel tidak bisa di-bind sebagai
 * parameter SQL.
 */
function unique_slug(string $base, string $table, ?string $exceptId = null): string
{
    if (!in_array($table, ['categories', 'subcategories'], true)) {
        throw new InvalidArgumentException('Tabel tidak dikenal.');
    }
    $base = rtrim(substr($base, 0, 36), '-') ?: 'kategori';
    $st = db()->prepare(
        "SELECT COUNT(*) FROM {$table} WHERE id = ?" . ($exceptId !== null ? ' AND id <> ?' : '')
    );
    $try = $base;
    $n = 1;
    while (true) {
        $args = [$try];
        if ($exceptId !== null) {
            $args[] = $exceptId;
        }
        $st->execute($args);
        if ((int) $st->fetchColumn() === 0) {
            return $try;
        }
        $n++;
        $try = $base . '-' . $n;
    }
}

function products_all(): array
{
    static $products = null;
    if ($products !== null) {
        return $products;
    }

    $products = [];
    $rows = db()->query(
        'SELECT * FROM products WHERE is_active = 1 ORDER BY sort, id'
    )->fetchAll();

    $variantRows = db()->query(
        'SELECT * FROM variants WHERE is_active = 1 ORDER BY sort, id'
    )->fetchAll();

    $byProduct = [];
    foreach ($variantRows as $v) {
        $byProduct[(int) $v['product_id']][] = [
            'id'         => (int) $v['id'],
            'label'      => $v['label'],
            'price'      => (int) $v['price'],
            'price_max'  => $v['price_max'] === null ? null : (int) $v['price_max'],
            'stock'      => $v['stock'] === null ? null : (int) $v['stock'],
            'sold'       => (int) $v['sold'],
        ];
    }

    foreach ($rows as $p) {
        $pid = (int) $p['id'];
        $variants = $byProduct[$pid] ?? [];
        if (!$variants) {
            continue; // produk tanpa varian aktif tidak bisa dijual
        }
        $p['id'] = $pid;
        $p['is_quote'] = (int) $p['is_quote'];
        $p['features'] = json_decode((string) $p['features'], true) ?: [];
        $p['images'] = array_values(array_filter(
            json_decode((string) $p['images'], true) ?: [],
            static fn(string $img): bool => is_file(BBY_ROOT . '/public/assets/img/' . basename($img))
        ));
        $p['variants'] = $variants;
        $products[] = $p;
    }

    return $products;
}

/**
 * Kategori "semua APK" gabungan UI owner (file owner: selectedApkSub
 * 'all_apk' menampilkan ['ai','streaming','design','study','utility']).
 * Nilainya hanya untuk filter katalog; tidak ada baris kategori DB-nya.
 */
const APK_ALL_CATS = ['ai', 'streaming', 'design', 'study', 'utility'];

function is_apk_all(string $cat): bool
{
    return $cat === 'apk';
}

/**
 * Daftar id kategori anggota grup nav (mis. 'apk' untuk Semua APK),
 * diurutkan nav_sort lalu sort. Sumber kebenaran: kolom categories.nav_group
 * yang diatur admin. Override setting `nav_apk_members` (CSV id) bila diisi;
 * fallback ke daftar bawaan owner bila kolom belum termigrasi.
 */
function apk_member_ids(): array
{
    $csv = trim((string) setting('nav_apk_members', ''));
    if ($csv !== '') {
        $ids = array_values(array_filter(array_map('trim', explode(',', $csv))));
        return $ids !== [] ? $ids : APK_ALL_CATS;
    }
    try {
        $rows = db()->query(
            "SELECT id FROM categories WHERE nav_group = 'apk' ORDER BY nav_sort, sort, id"
        )->fetchAll(PDO::FETCH_COLUMN);
        if ($rows) {
            return $rows;
        }
    } catch (Throwable) {
        // Kolom belum ada (DB belum termigrasi) — pakai bawaan.
    }
    return APK_ALL_CATS;
}

/**
 * Daftar grup navigasi atas (baris 1): id grup => label+emoji, urut tampil.
 * Label & emoji diatur admin lewat setting `nav_group_<id>_name` /
 * `nav_group_<id>_emoji` (tab Toko); kosong = bawaan owner. Urutan dari
 * MIN(nav_sort) kategori anggotanya.
 */
function nav_groups(): array
{
    static $groups = null;
    if ($groups !== null) {
        return $groups;
    }
    $groups = [
        'apk'      => ['emoji' => '👑', 'name' => 'APK Premium', 'sort' => 10],
        'game'     => ['emoji' => '🎮', 'name' => 'Top Up Game', 'sort' => 20],
        'joki'     => ['emoji' => '📝', 'name' => 'Joki Tugas', 'sort' => 30],
        'handmade' => ['emoji' => '🎀', 'name' => 'Hand Made', 'sort' => 40],
    ];
    foreach ($groups as $gid => &$g) {
        $name = trim((string) setting('nav_group_' . $gid . '_name', ''));
        if ($name !== '') {
            $g['name'] = $name;
        }
        $emoji = trim((string) setting('nav_group_' . $gid . '_emoji', ''));
        if ($emoji !== '') {
            $g['emoji'] = $emoji;
        }
    }
    unset($g);
    try {
        $rows = db()->query(
            "SELECT nav_group, MIN(nav_sort) AS ns FROM categories WHERE nav_group <> '' GROUP BY nav_group"
        )->fetchAll();
        foreach ($rows as $r) {
            $g = (string) $r['nav_group'];
            if (isset($groups[$g])) {
                $groups[$g]['sort'] = (int) $r['ns'];
            }
        }
    } catch (Throwable) {
        // Kolom belum ada — urutan bawaan.
    }
    uasort($groups, static fn($a, $b) => $a['sort'] <=> $b['sort']);
    return $groups;
}

/**
 * Saring katalog untuk halaman toko (fungsi murni agar mudah diuji).
 * $openMap = [category_id => bool]; $cat/$sub/$q = filter aktif.
 * $cat === 'apk' = gabungan semua kategori APK (UI owner "Semua APK").
 */
function catalog_filter(array $products, array $openMap, string $cat = '', string $sub = '', string $q = ''): array
{
    $out = [];
    foreach ($products as $p) {
        // Kategori tutup tidak boleh bisa dibuka/dilihat sama sekali.
        if (!($openMap[$p['category_id']] ?? false)) {
            continue;
        }
        if ($cat !== '' && $cat !== 'apk' && $p['category_id'] !== $cat) {
            continue;
        }
        if ($cat === 'apk' && !in_array($p['category_id'], apk_member_ids(), true)) {
            continue;
        }
        if ($sub !== '' && (string) ($p['subcategory_id'] ?? '') !== $sub) {
            continue;
        }
        if ($q !== '') {
            $hay = mb_strtolower($p['name'] . ' ' . $p['subtext'] . ' ' . $p['description'] . ' ' . $p['category_name']);
            if (!str_contains($hay, mb_strtolower($q))) {
                continue;
            }
        }
        $out[] = $p;
    }
    return $out;
}

function product_by_id(int $id, bool $includeInactive = false): ?array
{
    foreach (products_all() as $p) {
        if ($p['id'] === $id) {
            return $p;
        }
    }
    if (!$includeInactive) {
        return null;
    }
    return product_by_id_any($id);
}

/**
 * Ambil produk apa pun (termasuk yang disembunyikan dari katalog) — dipakai
 * panel admin supaya produk yang sudah dinonaktifkan masih bisa diaktifkan lagi.
 */
function product_by_id_any(int $id): ?array
{
    $pdo = db();
    $st = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $st->execute([$id]);
    $p = $st->fetch();
    if (!$p) {
        return null;
    }
    $p['id'] = (int) $p['id'];
    $p['is_quote'] = (int) $p['is_quote'];
    $p['features'] = json_decode((string) $p['features'], true) ?: [];
    $p['images'] = array_values(array_filter(
        json_decode((string) $p['images'], true) ?: [],
        static fn(string $img): bool => is_file(BBY_ROOT . '/public/assets/img/' . basename($img))
    ));

    $vs = $pdo->prepare('SELECT * FROM variants WHERE product_id = ? ORDER BY sort, id');
    $vs->execute([$id]);
    $p['variants'] = [];
    foreach ($vs->fetchAll() as $v) {
        $p['variants'][] = [
            'id'        => (int) $v['id'],
            'label'     => $v['label'],
            'price'     => (int) $v['price'],
            'price_max' => $v['price_max'] === null ? null : (int) $v['price_max'],
            'stock'     => $v['stock'] === null ? null : (int) $v['stock'],
            'sold'      => (int) $v['sold'],
        ];
    }
    return $p;
}

/** Semua produk termasuk yang non-aktif (khusus panel admin). */
function products_admin(): array
{
    $out = [];
    foreach (db()->query('SELECT id FROM products ORDER BY sort, id')->fetchAll() as $row) {
        $p = product_by_id_any((int) $row['id']);
        if ($p) {
            $out[] = $p;
        }
    }
    return $out;
}

function variant_of(array $product, int $variantId): ?array
{
    foreach ($product['variants'] as $v) {
        if ($v['id'] === $variantId) {
            return $v;
        }
    }
    return null;
}

function variant_available(array $variant): bool
{
    return $variant['stock'] === null || $variant['stock'] > 0;
}

/**
 * Label dan placeholder field data game mengikuti produk di keranjang.
 */
function game_field_info(array $cartLines): array
{
    $ids = array_column($cartLines, 'product_id');
    if (in_array(201, $ids, true)) {
        return ['label' => 'Username Roblox', 'placeholder' => 'Contoh: Username @bbylawstore'];
    }
    if (in_array(202, $ids, true)) {
        return ['label' => 'Tulis Growid & World Name', 'placeholder' => 'Contoh: Growid  : bbylastore, World : bbylaworld'];
    }
    return ['label' => 'ID Game / Username', 'placeholder' => 'Contoh: 12345678 / GrowID: Byla'];
}

// ---------------------------------------------------------------- keranjang
/**
 * Keranjang hidup di sesi server, bukan localStorage: pembeli yang membuka
 * dua perangkat tidak melihat keranjang yang berbeda, dan harga selalu
 * dihitung ulang dari database saat checkout.
 *
 * Struktur: [variant_id => qty]
 */
// -------------------------------------------------- data form per produk
/**
 * Form checkout setiap varian disimpan terpisah di sesi. Jadi kalau pembeli
 * memasukkan banyak produk, data game/catatan tiap produk tidak tertukar.
 */
function cart_forms_get(): array
{
    start_session();
    $forms = $_SESSION['cart_forms'] ?? [];
    return is_array($forms) ? $forms : [];
}

function cart_form_get(int $variantId): array
{
    $forms = cart_forms_get();
    $row = $forms[$variantId] ?? [];
    return is_array($row) ? $row : [];
}

function cart_form_set(int $variantId, array $data): void
{
    start_session();
    if (!isset($_SESSION['cart_forms']) || !is_array($_SESSION['cart_forms'])) {
        $_SESSION['cart_forms'] = [];
    }
    $_SESSION['cart_forms'][$variantId] = [
        'name'    => (string) ($data['name'] ?? ''),
        'phone'   => (string) ($data['phone'] ?? ''),
        'game_id' => (string) ($data['game_id'] ?? ''),
        'payment' => (string) ($data['payment'] ?? ''),
        'note'    => (string) ($data['note'] ?? ''),
    ];
}

function cart_form_remove(int $variantId): void
{
    start_session();
    unset($_SESSION['cart_forms'][$variantId]);
}

function cart_get(): array
{
    start_session();
    $cart = $_SESSION['cart'] ?? [];
    return is_array($cart) ? $cart : [];
}

function cart_set(array $cart): void
{
    start_session();
    $_SESSION['cart'] = $cart;
}

function cart_add(int $variantId, int $qty = 1): array
{
    $cart = cart_get();
    $cart[$variantId] = min(20, ($cart[$variantId] ?? 0) + max(1, $qty));
    cart_set($cart);
    return cart_lines();
}

function cart_remove(int $variantId): array
{
    $cart = cart_get();
    unset($cart[$variantId]);
    cart_form_remove($variantId);
    cart_set($cart);
    return cart_lines();
}

function cart_set_qty(int $variantId, int $qty): array
{
    $cart = cart_get();
    if ($qty <= 0) {
        unset($cart[$variantId]);
    } else {
        $cart[$variantId] = min(20, $qty);
    }
    cart_set($cart);
    return cart_lines();
}

function cart_clear(): void
{
    start_session();
    unset($_SESSION['cart'], $_SESSION['cart_token'], $_SESSION['cart_forms']);
}

/**
 * Baris keranjang yang sudah divalidasi terhadap database.
 * Varian yang stoknya habis / produknya dimatikan otomatis dikeluarkan.
 */
function cart_lines(): array
{
    $cart = cart_get();
    if (!$cart) {
        return ['lines' => [], 'count' => 0, 'total' => 0, 'dropped' => []];
    }

    $lines = [];
    $dropped = [];
    $count = 0;
    $total = 0;

    foreach ($cart as $vid => $qty) {
        $vid = (int) $vid;
        $qty = (int) $qty;
        $product = null;
        $variant = null;
        foreach (products_all() as $p) {
            $v = variant_of($p, $vid);
            if ($v) {
                $product = $p;
                $variant = $v;
                break;
            }
        }
        if (!$product || !$variant || !variant_available($variant) || (int) $product['is_quote'] === 1) {
            $dropped[] = $vid;
            continue;
        }
        $cat = category_map()[$product['category_id']] ?? null;
        if (!$cat || !(int) $cat['is_open']) {
            $dropped[] = $vid;
            continue;
        }
        $qty = min($qty, 20);
        if ($variant['stock'] !== null) {
            $qty = min($qty, $variant['stock']);
        }
        if ($qty <= 0) {
            $dropped[] = $vid;
            continue;
        }

        $lines[] = [
            'variant_id'    => $vid,
            'product_id'    => $product['id'],
            'name'          => $product['name'],
            'category_id'   => $product['category_id'],
            'category_name' => $product['category_name'],
            'variant_label' => $variant['label'],
            'unit_price'    => $variant['price'],
            'price_max'     => $variant['price_max'],
            'qty'           => $qty,
            'subtotal'      => $variant['price'] * $qty,
            'is_quote'      => $product['is_quote'],
            'icon'          => $product['icon'],
            'accent'        => $product['accent'],
            'stock'         => $variant['stock'],
            'form'          => cart_form_get($vid),
        ];
        $count += $qty;
        $total += $variant['price'] * $qty;
    }

    if ($dropped) {
        $clean = $cart;
        foreach ($dropped as $vid) {
            unset($clean[$vid]);
        }
        cart_set($clean);
    }

    return ['lines' => $lines, 'count' => $count, 'total' => $total, 'dropped' => $dropped];
}

// ------------------------------------------------------------------- pesanan
function order_code(): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $suffix = '';
    for ($i = 0; $i < 5; $i++) {
        $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return 'BBY-' . date('ymd') . '-' . $suffix;
}

function order_find(string $code): ?array
{
    $st = db()->prepare('SELECT * FROM orders WHERE code = ?');
    $st->execute([$code]);
    $order = $st->fetch();
    if (!$order) {
        return null;
    }
    $st = db()->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
    $st->execute([(int) $order['id']]);
    $order['items'] = $st->fetchAll();
    return $order;
}

function normalize_phone(string $raw): ?string
{
    $digits = preg_replace('/\D+/', '', $raw) ?? '';
    if ($digits === '') {
        return null;
    }
    if (str_starts_with($digits, '62')) {
        $digits = '0' . substr($digits, 2);
    } elseif (str_starts_with($digits, '8')) {
        $digits = '0' . $digits;
    }
    if (strlen($digits) < 9 || strlen($digits) > 15) {
        return null;
    }
    return $digits;
}

function wa_number(string $local): string
{
    $digits = preg_replace('/\D+/', '', $local) ?? '';
    if (str_starts_with($digits, '0')) {
        $digits = '62' . substr($digits, 1);
    }
    return $digits;
}

/** Status pesanan yang dikenal. */
const ORDER_STATUSES = [
    'baru'     => 'Baru',
    'diproses' => 'Diproses',
    'selesai'  => 'Selesai',
    'batal'    => 'Dibatalkan',
];
