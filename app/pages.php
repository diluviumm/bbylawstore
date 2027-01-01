<?php
/**
 * Render halaman publik + admin. Setiap fungsi di sini mengembalikan void dan
 * mencetak HTML; dipanggil dari router.
 */

declare(strict_types=1);

// ------------------------------------------------------------------- publik
function render_store(): void
{
    $cats = categories_all();
    $products = products_all();
    $q = trim((string) ($_GET['q'] ?? ''));
    $cat = trim((string) ($_GET['kategori'] ?? ''));
    $sub = trim((string) ($_GET['sub'] ?? ''));
    $theme = theme_from_request();

    $openMap = [];
    foreach ($cats as $c) {
        $openMap[$c['id']] = (int) $c['is_open'] === 1;
    }
    $catClosed = false;
    if ($cat !== '' && !is_apk_all($cat)) {
        if (!array_key_exists($cat, $openMap)) {
            http_response_code(404);
            echo layout('errors/404', ['title' => 'Kategori tidak tersedia', 'theme' => theme_from_request()]);
            return;
        }
        // Kategori dikenal tapi sedang ditutup: tampilkan halaman kategori
        // dengan pesan tutup (bukan 404 — kategori ini memang ada di toko).
        $catClosed = !$openMap[$cat];
    }

    // Bar kategori kedua: hanya muncul untuk kategori aktif yang punya
    // subkategori terbuka. Sub yang tidak dikenal ditolak (404), sama
    // seperti kategori.
    $subcats = [];
    $subName = '';
    if ($cat !== '' && !$catClosed && !is_apk_all($cat)) {
        foreach (subcategories_all($cat, true) as $s) {
            $subcats[$s['id']] = $s;
            if ($s['id'] === $sub) {
                $subName = $s['name'];
            }
        }
        if ($sub !== '' && $subName === '') {
            http_response_code(404);
            echo layout('errors/404', ['title' => 'Subkategori tidak tersedia', 'theme' => theme_from_request()]);
            return;
        }
    } else {
        $sub = ''; // sub tanpa kategori induk tidak bermakna
    }

    $filtered = catalog_filter($products, $openMap, $cat, $sub, $q);
    $openProducts = catalog_filter($products, $openMap);

    $cart = cart_lines();

    $title = 'Katalog';
    if ($subName !== '') {
        $title = $subName;
    } elseif (is_apk_all($cat)) {
        $title = 'Semua APK';
    } elseif ($cat !== '') {
        $title = category_map()[$cat]['name'] ?? 'Katalog';
    }
    // Judul tab/hasil pencarian halaman utama mengikuti file owner:
    // "Bbylaa Store - APK Premium, Joki Tugas & Top Up Game".
    // layout() menambahkan " — {store_name}" untuk halaman lain; untuk
    // katalog utama judul sudah memuat nama toko, jadi judul utuh
    // dikirim lewat $titleFull di bawah.
    $titleFull = null;
    if ($cat === '' && $subName === '' && $q === '') {
        $titleFull = setting('store_name', 'Bbylaa Store') . ' - APK Premium, Joki Tugas & Top Up Game';
    }

    // SEO: metadata mengikuti konteks; halaman hasil pencarian tidak diindeks.
    $desc = 'Katalog Bbylaa Store: APK premium, top up game, joki tugas, streaming, dan handmade.';
    if ($subName !== '') {
        $desc = $subName . ' - ' . $desc;
    } elseif (is_apk_all($cat)) {
        $desc = 'Semua APK - ' . $desc;
    } elseif ($cat !== '') {
        $desc = (category_map()[$cat]['name'] ?? 'Katalog') . ' - ' . $desc;
    }
    $canonical = null;
    $robots = null;
    if ($q !== '') {
        $canonical = base_url() . '/';
        $robots = 'noindex, follow';
    }

    echo layout('store', [
        'title'    => $title,
        'titleFull'=> $titleFull,
        'desc'     => $desc,
        'canonical'=> $canonical,
        'robots'   => $robots,
        'cats'     => $cats,
        'subcats'  => $subcats,
        'allSubcats' => subcategories_grouped(true),
        'products' => $openProducts,
        'matched'  => array_flip(array_column($filtered, 'id')),
        'matchedCount' => count($filtered),
        'openMap'  => $openMap,
        'catClosed'=> $catClosed,
        'q'        => $q,
        'activeCat'=> $cat,
        'activeSub'=> $sub,
        'cart'     => $cart,
        'theme'    => $theme,
    ]);
}

function render_product(int $id): void
{
    $product = product_by_id($id);
    if (!$product) {
        http_response_code(404);
        echo layout('errors/404', ['title' => 'Produk tidak ditemukan', 'theme' => theme_from_request()]);
        return;
    }
    $cat = category_map()[$product['category_id']] ?? null;
    $isOpen = $cat && (int) $cat['is_open'] === 1;
    if (!$isOpen) {
        http_response_code(404);
        echo layout('errors/404', ['title' => 'Layanan tidak tersedia', 'theme' => theme_from_request()]);
        return;
    }

    echo layout('product', [
        'title'    => $product['name'],
        'desc'     => $product['description'],
        'ogImage'  => $product['images'] ? base_url() . '/assets/img/' . $product['images'][0] : null,
        'product'  => $product,
        'cat'      => $cat,
        'isOpen'   => $isOpen,
        'cart'     => cart_lines(),
        'theme'    => theme_from_request(),
    ]);
}

function render_product_fragment(): void
{
    $product = product_by_id((int) ($_GET['id'] ?? 0));
    if (!$product) {
        http_response_code(404);
        echo '<p class="text-sm text-rose-200">Produk tidak ditemukan.</p>';
        return;
    }
    $cat = category_map()[$product['category_id']] ?? null;
    if (!$cat || (int) $cat['is_open'] !== 1) {
        http_response_code(404);
        echo '<p class="text-sm text-rose-200">Layanan sedang tutup.</p>';
        return;
    }
    echo view('product-detail-fragment', ['product' => $product]);
}

function render_cart(): void
{
    // Endpoint state keranjang untuk JS (dipakai setelah setiap mutasi).
    if (($_GET['json'] ?? '') === '1') {
        $state = cart_lines();
        json_response([
            'ok'    => true,
            'count' => $state['count'],
            'total' => $state['total'],
            'lines' => array_map(static fn(array $l): array => [
                'variant_id'    => $l['variant_id'],
                'product_id'    => $l['product_id'],
                'category_id'   => $l['category_id'],
                'name'          => $l['name'],
                'variant_label' => $l['variant_label'],
                'qty'           => $l['qty'],
                'subtotal'      => $l['subtotal'],
                'stock'         => $l['stock'],
                'form'          => $l['form'] ?? [],
                'icon'          => $l['icon'],
                'grad'          => accent_classes($l['accent'])['grad'],
            ], $state['lines']),
        ]);
    }

    echo layout('cart', [
        'title' => 'Keranjang',
        'desc'  => 'Keranjang belanja Bbylaa Store.',
        'cart'  => cart_lines(),
        'theme' => theme_from_request(),
    ]);
}

function render_checkout(): void
{
    $cart = cart_lines();
    if (!$cart['lines']) {
        flash('error', 'Keranjang kamu masih kosong.');
        redirect('/keranjang');
    }

    $hasGame = false;
    foreach ($cart['lines'] as $l) {
        if ($l['category_id'] === 'game') {
            $hasGame = true;
        }
    }
    $gameInfo = game_field_info($cart['lines']);
    echo layout('checkout', [
        'title'          => 'Checkout',
        'desc'           => 'Konfirmasi data pemesan dan selesaikan pesanan.',
        'cart'           => $cart,
        'hasGame'        => $hasGame,
        'gameLabel'      => $gameInfo['label'],
        'gamePlaceholder'=> $gameInfo['placeholder'],
        'theme'          => theme_from_request(),
    ]);
}

function render_track(): void
{
    $code = strtoupper(trim((string) ($_GET['kode'] ?? '')));
    $order = $code !== '' ? order_find($code) : null;

    echo layout('track', [
        'title' => 'Lacak Pesanan',
        'desc'  => 'Lacak status pesanan Bbylaa Store dengan kode pesanan.',
        'code'  => $code,
        'order' => $order,
        'theme' => theme_from_request(),
    ]);
}

function render_order_result(): void
{
    $code = strtoupper(trim((string) ($_GET['kode'] ?? '')));
    $order = $code !== '' ? order_find($code) : null;

    echo layout('order-done', [
        'title' => 'Pesanan Diterima',
        'desc'  => 'Konfirmasi pesanan Bbylaa Store.',
        'code'  => $code,
        'order' => $order,
        'theme' => theme_from_request(),
    ]);
}

function theme_from_request(): string
{
    // Tema default terang (pastel owner); tema gelap lewat tombol 🌙 di klien.
    return 'light';
}

// -------------------------------------------------------------------- admin
function render_admin_backgrounds(): void
{
    $admin = require_admin();
    echo admin_layout('admin/backgrounds', [
        'title' => 'Background Toko',
        'nav'   => 'background',
        'admin' => $admin,
        'bgs'   => backgrounds_all(),
        'plain' => background_is_plain(),
        'theme' => 'dark',
    ]);
}

function render_admin_banner(): void
{
    $admin = require_admin();
    echo admin_layout('admin/banner', [
        'title' => 'Banner Beranda',
        'nav'   => 'banner',
        'admin' => $admin,
        'theme' => 'dark',
    ]);
}

function render_admin_login(): void
{
    if (admin_user()) {
        redirect('/admin/pesanan');
    }
    echo layout('admin/login', [
        'title' => 'Masuk Admin',
        'desc'  => 'Halaman masuk admin Bbylaa Store.',
        'theme' => theme_from_request(),
    ]);
}

function admin_stats(): array
{
    $pdo = db();
    $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Makassar')))->format('Y-m-d');

    $total = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    $baru = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'baru'")->fetchColumn();
    $omzet = (int) $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status != 'batal'")->fetchColumn();
    $st = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE substr(created_at,1,10) = ?");
    $st->execute([$today]);
    $hariIni = (int) $st->fetchColumn();
    $st = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM orders WHERE substr(created_at,1,10) = ? AND status != 'batal'");
    $st->execute([$today]);
    $omzetHariIni = (int) $st->fetchColumn();

    return compact('total', 'baru', 'omzet', 'hariIni', 'omzetHariIni');
}

function render_admin_orders(): void
{
    $admin = require_admin();
    $pdo = db();
    $status = trim((string) ($_GET['status'] ?? ''));
    $q = trim((string) ($_GET['q'] ?? ''));
    $page = max(1, (int) ($_GET['halaman'] ?? 1));
    $per = 50;
    $off = ($page - 1) * $per;

    $where = ' WHERE 1=1';
    $args = [];
    if ($status !== '' && isset(ORDER_STATUSES[$status])) {
        $where .= ' AND status = ?';
        $args[] = $status;
    }
    if ($q !== '') {
        $where .= ' AND (code LIKE ? OR customer_name LIKE ? OR customer_phone LIKE ?)';
        $like = '%' . addcslashes($q, '%_\\') . '%';
        array_push($args, $like, $like, $like);
    }

    $cnt = $pdo->prepare('SELECT COUNT(*) FROM orders' . $where);
    $cnt->execute($args);
    $totalOrders = (int) $cnt->fetchColumn();
    $pages = max(1, (int) ceil($totalOrders / $per));
    $page = min($page, $pages);

    $st = $pdo->prepare('SELECT * FROM orders' . $where . ' ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?');
    $i = 1;
    foreach ($args as $a) {
        $st->bindValue($i++, $a);
    }
    $st->bindValue($i++, $per, PDO::PARAM_INT);
    $st->bindValue($i, $off, PDO::PARAM_INT);
    $st->execute();
    $orders = $st->fetchAll();

    // Ambil item untuk daftar (hindari N+1: satu query untuk semua order).
    $itemsByOrder = [];
    if ($orders) {
        $ids = array_map(fn($o) => (int) $o['id'], $orders);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $it = $pdo->prepare("SELECT * FROM order_items WHERE order_id IN ($in) ORDER BY id");
        $it->execute($ids);
        foreach ($it->fetchAll() as $row) {
            $itemsByOrder[(int) $row['order_id']][] = $row;
        }
    }

    echo admin_layout('admin/orders', [
        'title'        => 'Pesanan',
        'desc'         => 'Dashboard pesanan Bbylaa Store.',
        'admin'        => $admin,
        'orders'       => $orders,
        'itemsByOrder' => $itemsByOrder,
        'stats'        => admin_stats(),
        'status'       => $status,
        'q'            => $q,
        'page'         => $page,
        'pages'        => $pages,
        'totalOrders'  => $totalOrders,
        'theme' => theme_from_request(),
        'nav'          => 'orders',
    ]);
}

/** Ringkasan penjualan untuk pemilik: omzet, tren 30 hari, produk terlaris. */
function admin_analytics(): array
{
    $pdo = db();
    $today = new DateTimeImmutable('now', new DateTimeZone('Asia/Makassar'));
    $from = fn(int $days): string => $today->sub(new DateInterval('P' . $days . 'D'))->format('Y-m-d');

    $agg = $pdo->prepare("SELECT COALESCE(SUM(total),0), COUNT(*) FROM orders WHERE status != 'batal' AND substr(created_at,1,10) >= ?");
    $agg->execute([$from(7)]);
    [$omzet7, $order7] = array_map('intval', $agg->fetch(PDO::FETCH_NUM));
    $agg->execute([$from(30)]);
    [$omzet30, $order30] = array_map('intval', $agg->fetch(PDO::FETCH_NUM));
    $omzetAll = (int) $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status != 'batal'")->fetchColumn();

    $daily = $pdo->prepare("SELECT substr(created_at,1,10) d, COALESCE(SUM(total),0) o, COUNT(*) n
                           FROM orders WHERE status != 'batal' AND substr(created_at,1,10) >= ? GROUP BY d");
    $daily->execute([$from(29)]);
    $byDay = [];
    foreach ($daily->fetchAll() as $row) {
        $byDay[$row['d']] = [(int) $row['o'], (int) $row['n']];
    }
    $series = [];
    for ($i = 29; $i >= 0; $i--) {
        $d = $today->sub(new DateInterval('P' . $i . 'D'))->format('Y-m-d');
        $series[] = ['date' => $d, 'omzet' => $byDay[$d][0] ?? 0, 'count' => $byDay[$d][1] ?? 0];
    }

    $top = $pdo->prepare("SELECT oi.product_name, SUM(oi.subtotal) rev, SUM(oi.qty) qty
                         FROM order_items oi JOIN orders o ON o.id = oi.order_id
                         WHERE o.status != 'batal' AND substr(o.created_at,1,10) >= ?
                         GROUP BY oi.product_name ORDER BY rev DESC LIMIT 10");
    $top->execute([$from(30)]);

    $statuses = [];
    foreach ($pdo->query('SELECT status, COUNT(*) n FROM orders GROUP BY status') as $row) {
        $statuses[$row['status']] = (int) $row['n'];
    }

    return [
        'omzet7' => $omzet7, 'order7' => $order7,
        'omzet30' => $omzet30, 'order30' => $order30,
        'omzetAll' => $omzetAll,
        'aov30' => $order30 ? intdiv($omzet30, $order30) : 0,
        'series' => $series,
        'top' => $top->fetchAll(),
        'statuses' => $statuses,
    ];
}

function render_admin_analytics(): void
{
    $admin = require_admin();
    echo admin_layout('admin/analytics', [
        'title' => 'Ringkasan Penjualan',
        'desc'  => 'Ringkasan omzet, tren, dan produk terlaris Bbylaa Store.',
        'admin' => $admin,
        'summary' => admin_analytics(),
        'theme' => 'dark',
        'nav'   => 'overview',
    ]);
}

/** Ekspor seluruh pesanan ke CSV (aman untuk Excel, anti formula injection). */
function render_admin_analytics_csv(): void
{
    require_admin();
    audit('orders.export', 'CSV semua pesanan');

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="bbylaa-pesanan-' . date('Ymd-His') . '.csv"');
    header('X-Content-Type-Options: nosniff');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM: Excel membaca UTF-8 dengan benar
    fputcsv($out, ['kode', 'tanggal', 'nama', 'telepon', 'status', 'total', 'item', 'catatan']);
    foreach (db()->query('SELECT * FROM orders ORDER BY id DESC') as $o) {
        fputcsv($out, array_map('csv_safe', [
            $o['code'], $o['created_at'], $o['customer_name'], $o['customer_phone'],
            $o['status'], $o['total'], $o['item_count'], $o['note'],
        ]));
    }
    fclose($out);
    exit;
}

function render_admin_audit(): void
{
    $admin = require_admin();
    $page = max(1, (int) ($_GET['halaman'] ?? 1));
    $per = 100;
    $total = (int) db()->query('SELECT COUNT(*) FROM audit_log')->fetchColumn();
    $pages = max(1, (int) ceil($total / $per));
    $page = min($page, $pages);

    $st = db()->prepare('SELECT * FROM audit_log ORDER BY id DESC LIMIT :lim OFFSET :off');
    $st->bindValue(':lim', $per, PDO::PARAM_INT);
    $st->bindValue(':off', ($page - 1) * $per, PDO::PARAM_INT);
    $st->execute();

    echo admin_layout('admin/audit', [
        'title' => 'Audit Log',
        'desc'  => 'Jejak aktivitas admin dan pesanan Bbylaa Store.',
        'admin' => $admin,
        'rows'  => $st->fetchAll(),
        'total' => $total,
        'page'  => $page,
        'pages' => $pages,
        'theme' => 'dark',
        'nav'   => 'audit',
    ]);
}

function render_admin_order_detail(int $id): void
{
    $admin = require_admin();
    $pdo = db();
    $st = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
    $st->execute([$id]);
    $order = $st->fetch();
    if (!$order) {
        http_response_code(404);
        echo layout('errors/404', ['title' => 'Pesanan tidak ditemukan', 'theme' => theme_from_request()]);
        return;
    }
    $st = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
    $st->execute([$id]);
    $order['items'] = $st->fetchAll();

    echo admin_layout('admin/order-detail', [
        'title' => 'Pesanan ' . $order['code'],
        'desc'  => 'Detail pesanan.',
        'admin' => $admin,
        'order' => $order,
        'theme' => theme_from_request(),
        'nav'   => 'orders',
    ]);
}

function render_admin_products(): void
{
    $admin = require_admin();
    $editId = (int) ($_GET['edit'] ?? 0);
    $edit = $editId ? product_by_id($editId, true) : null;

    echo admin_layout('admin/products', [
        'title'    => 'Produk & Stok',
        'desc'     => 'Kelola katalog Bbylaa Store.',
        'admin'    => $admin,
        'products' => products_admin(),
        'cats'     => categories_all(),
        'subcats'  => subcategories_grouped(),
        'edit'     => $edit,
        'theme' => theme_from_request(),
        'nav'      => 'products',
    ]);
}

function render_admin_settings(): void
{
    $admin = require_admin();
    echo admin_layout('admin/settings', [
        'title'  => 'Pengaturan',
        'desc'   => 'Pengaturan toko Bbylaa Store.',
        'admin'  => $admin,
        'cats'   => categories_all(),
        'subcats'=> subcategories_grouped(),
        'theme' => theme_from_request(),
        'nav'    => 'settings',
    ]);
}

function render_admin_account(): void
{
    $admin = require_admin();
    echo admin_layout('admin/account', [
        'title' => 'Akun Admin',
        'desc'  => 'Ganti password admin.',
        'admin' => $admin,
        'theme' => theme_from_request(),
        'nav'   => 'account',
    ]);
}
