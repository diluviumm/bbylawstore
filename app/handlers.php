<?php
/**
 * Handler HTTP: keranjang, checkout, lacak pesanan, dan seluruh aksi admin.
 * Dimuat oleh public/index.php.
 */

declare(strict_types=1);

// ------------------------------------------------------------------ helpers
function post_str(string $key, int $max = 500): string
{
    $v = $_POST[$key] ?? '';
    if (!is_string($v)) {
        return '';
    }
    $v = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '');
    return mb_substr($v, 0, $max);
}

function post_int(string $key, int $default = 0): int
{
    $v = $_POST[$key] ?? null;
    return is_numeric($v) ? (int) $v : $default;
}

function wants_json(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $xrw    = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    return str_contains($accept, 'application/json') || strtolower($xrw) === 'xmlhttprequest';
}

// ------------------------------------------------------------------ keranjang
function handle_cart_add(): never
{
    $vid = post_int('variant_id');
    $qty = max(1, min(20, post_int('qty', 1)));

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

    if (!$product || !$variant) {
        json_response(['ok' => false, 'error' => 'Produk tidak ditemukan.'], 404);
    }
    if ((int) $product['is_quote'] === 1) {
        json_response(['ok' => false, 'error' => 'Layanan ini dipesan lewat konsultasi WhatsApp, bukan keranjang.'], 409);
    }
    $cat = category_map()[$product['category_id']] ?? null;
    if (!$cat || !(int) $cat['is_open']) {
        json_response(['ok' => false, 'error' => 'Kategori ini sedang tutup.'], 409);
    }
    if (!variant_available($variant)) {
        json_response(['ok' => false, 'error' => 'Stok paket ini sedang habis.'], 409);
    }

    $state = cart_add($vid, $qty);
    json_response([
        'ok'      => true,
        'message' => $product['name'] . ' ditambahkan ke keranjang.',
        'count'   => $state['count'],
        'total'   => $state['total'],
    ]);
}

/**
 * Jalur tanpa JavaScript: form biasa POST ke sini, lalu redirect ke /keranjang.
 * Dipakai sebagai fallback bila store.js gagal dimuat sama sekali.
 */
function handle_cart_add_form(): never
{
    $vid = post_int('variant_id');
    $qty = max(1, min(20, post_int('qty', 1)));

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

    if (!$product || !$variant) {
        flash('error', 'Produk tidak ditemukan.');
        redirect('/');
    }
    if ((int) $product['is_quote'] === 1) {
        flash('error', 'Layanan ini dipesan lewat konsultasi WhatsApp, bukan keranjang.');
        redirect('/produk?id=' . $product['id']);
    }
    $cat = category_map()[$product['category_id']] ?? null;
    if (!$cat || !(int) $cat['is_open']) {
        flash('error', 'Kategori ini sedang tutup.');
        redirect('/produk?id=' . $product['id']);
    }
    if (!variant_available($variant)) {
        flash('error', 'Stok paket ini sedang habis.');
        redirect('/produk?id=' . $product['id']);
    }

    cart_add($vid, $qty);
    flash('ok', $product['name'] . ' ditambahkan ke keranjang.');
    redirect(post_str('direct', 4) === '1' ? '/checkout' : '/keranjang');
}

function handle_cart_set(): never
{
    $vid = post_int('variant_id');
    $qty = post_int('qty', 0);
    $state = cart_set_qty($vid, $qty);
    json_response(['ok' => true, 'count' => $state['count'], 'total' => $state['total']]);
}

function handle_cart_remove(): never
{
    $vid = post_int('variant_id');
    $state = cart_remove($vid);
    json_response(['ok' => true, 'count' => $state['count'], 'total' => $state['total']]);
}

/** Simpan data checkout untuk SATU produk di keranjang (bukan buat pesanan). */
function handle_cart_form_save(): never
{
    $vid = post_int('variant_id');
    $state = single_variant_state($vid, 1);
    if (!$state) {
        json_response(['ok' => false, 'error' => 'Produk tidak ditemukan.'], 404);
    }
    cart_form_set($vid, [
        'name'    => post_str('name', 80),
        'phone'   => post_str('phone', 30),
        'game_id' => post_str('game_id', 120),
        'payment' => post_str('payment', 40),
        'note'    => post_str('note', 400),
    ]);
    audit('cart.form.save', 'varian ' . $vid, 'pembeli');
    json_response(['ok' => true, 'message' => 'Data produk tersimpan.']);
}

/** Jalur tanpa JavaScript: hapus item lalu kembali ke halaman asal. */
function handle_cart_remove_form(): never
{
    $vid = post_int('variant_id');
    $back = post_str('back', 12);
    cart_remove($vid);
    flash('ok', 'Item dihapus dari keranjang.');
    redirect($back === 'checkout' ? '/checkout' : '/keranjang');
}

// ------------------------------------------------------------------- checkout

/**
 * Balasan checkout: JSON untuk fetch, redirect untuk form tanpa JavaScript.
 * Satu jalur logika — jangan duplikasi transaksi pesanan.
 */
function checkout_respond(array $data, int $status = 200): never
{
    if (wants_json()) {
        json_response($data, $status);
    }

    if (!empty($data['ok'])) {
        redirect('/pesanan?kode=' . urlencode((string) $data['code']));
    }

    flash('error', (string) ($data['error'] ?? 'Checkout gagal.'));
    redirect('/checkout');
}

/**
 * Inti perbaikan: pesanan disimpan ke database SEBELUM pembeli dikirim ke
 * WhatsApp. Harga, stok, dan status kategori divalidasi ulang dari server —
 * bukan dari apa pun yang dikirim browser.
 */
/**
 * Simpan pesanan dari state baris yang sudah divalidasi server.
 * Dipakai checkout keranjang dan checkout modal per produk.
 *
 * @return array{ok:true,code:string,total:int,redirect:string,wa:string}
 */
function place_order(array $state, string $name, string $phone, string $note, string $payment, string $gameId): array
{
    $noteParts = [];
    if ($gameId !== '') {
        $noteParts[] = 'Data Game: ' . $gameId;
    }
    if ($note !== '') {
        $noteParts[] = $note;
    }
    // Gabungkan data khusus tiap produk (tersimpan per varian di sesi).
    foreach ($state['lines'] as $l) {
        $f = $l['form'] ?? [];
        $bits = [];
        if (($f['game_id'] ?? '') !== '') {
            $bits[] = 'Data Game ' . $l['name'] . ': ' . $f['game_id'];
        }
        if (($f['note'] ?? '') !== '') {
            $bits[] = 'Catatan ' . $l['name'] . ': ' . $f['note'];
        }
        if ($bits) {
            $noteParts[] = implode(' | ', $bits);
        }
    }
    $finalNote = implode(' | ', $noteParts);

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $code = order_code();
        for ($i = 0; $i < 5; $i++) {
            $exists = $pdo->prepare('SELECT 1 FROM orders WHERE code = ?');
            $exists->execute([$code]);
            if (!$exists->fetchColumn()) {
                break;
            }
            $code = order_code();
        }

        $st = $pdo->prepare(
            'INSERT INTO orders (code, customer_name, customer_phone, note, payment, status, source, total, item_count, created_at, updated_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)'
        );
        $st->execute([
            $code, $name, $phone, $finalNote, $payment, 'baru', 'web',
            $state['total'], $state['count'], now(), now(),
        ]);
        $orderId = (int) $pdo->lastInsertId();

        $insItem = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, product_name, variant_id, variant_label, unit_price, price_max, qty, subtotal, category_name)
             VALUES (?,?,?,?,?,?,?,?,?,?)'
        );
        foreach ($state['lines'] as $l) {
            $insItem->execute([
                $orderId, $l['product_id'], $l['name'], $l['variant_id'], $l['variant_label'],
                $l['unit_price'], $l['price_max'], $l['qty'], $l['subtotal'], $l['category_name'],
            ]);

            if ($l['stock'] !== null) {
                $dec = $pdo->prepare(
                    'UPDATE variants SET stock = stock - ?, sold = sold + ?
                     WHERE id = ? AND stock IS NOT NULL AND stock >= ?'
                );
                $dec->execute([$l['qty'], $l['qty'], $l['variant_id'], $l['qty']]);
                if ($dec->rowCount() === 0) {
                    throw new RuntimeException('Stok ' . $l['name'] . ' habis saat checkout.');
                }
            } else {
                $pdo->prepare('UPDATE variants SET sold = sold + ? WHERE id = ?')
                    ->execute([$l['qty'], $l['variant_id']]);
            }
        }

        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        error_log('[bbylaa] checkout gagal: ' . $ex->getMessage());
        checkout_respond(['ok' => false, 'error' => 'Pesanan gagal disimpan. Coba lagi atau hubungi admin.'], 500);
    }

    audit('order.create', $code . ' • ' . rupiah($state['total']) . ' • ' . $state['count'] . ' item', $name);

    $order = order_find($code);
    $waText = wa_message($order);

    return [
        'ok'       => true,
        'code'     => $code,
        'total'    => $state['total'],
        'redirect' => '/pesanan?kode=' . urlencode($code),
        'wa'       => 'https://wa.me/' . wa_number((string) setting('admin_whatsapp', '6282318613826'))
                      . '?text=' . rawurlencode($waText),
    ];
}

/**
 * Baris keranjang untuk SATU varian (dipakai checkout modal produk).
 * Semua harga/status/stok tetap diverifikasi dari database.
 */
function single_variant_state(int $variantId, int $qty = 1): ?array
{
    $qty = max(1, min(20, $qty));
    foreach (products_all() as $p) {
        $v = variant_of($p, $variantId);
        if (!$v) {
            continue;
        }
        if ((int) $p['is_quote'] === 1) {
            return null; // layanan konsultasi tidak bisa checkout langsung
        }
        $cat = category_map()[$p['category_id']] ?? null;
        if (!$cat || (int) $cat['is_open'] !== 1 || !variant_available($v)) {
            return null;
        }
        if ($v['stock'] !== null && $qty > (int) $v['stock']) {
            return null;
        }
        $subtotal = (int) $v['price'] * $qty;
        return [
            'lines' => [[
                'product_id'    => $p['id'],
                'name'          => $p['name'],
                'category_id'   => $p['category_id'],
                'category_name' => $p['category_name'],
                'variant_id'    => $v['id'],
                'variant_label' => $v['label'],
                'unit_price'    => (int) $v['price'],
                'price_max'     => $v['price_max'],
                'qty'           => $qty,
                'subtotal'      => $subtotal,
                'stock'         => $v['stock'],
            ]],
            'count' => $qty,
            'total' => $subtotal,
        ];
    }
    return null;
}

function handle_checkout(): never
{
    if (!throttle('checkout', 30, 60)) {
        checkout_respond(['ok' => false, 'error' => 'Terlalu banyak percobaan checkout. Tunggu sebentar.'], 429);
    }

    $name  = post_str('name', 80);
    $phoneRaw = post_str('phone', 30);
    $note  = post_str('note', 400);
    $payment = post_str('payment', 40);
    $gameId  = post_str('game_id', 120);

    $errors = [];
    if (mb_strlen($name) < 2) {
        $errors['name'] = 'Nama minimal 2 karakter.';
    }
    $phone = normalize_phone($phoneRaw);
    if ($phone === null) {
        $errors['phone'] = 'Nomor WhatsApp tidak valid (contoh: 0821xxxxxxxx).';
    }

    $allowedPayments = array_filter(array_map('trim', explode(',', (string) setting('payments', 'QRIS,DANA / E-Wallet,Transfer Bank'))));
    if ($payment !== '' && !in_array($payment, $allowedPayments, true)) {
        $payment = $allowedPayments ? reset($allowedPayments) : '';
    }

    $state = cart_lines();
    if (!$state['lines']) {
        $errors['cart'] = 'Keranjang kosong atau semua item sudah tidak tersedia.';
    }
    foreach ($state['lines'] as $l) {
        $p = product_by_id((int) $l['product_id']);
        $cat = $p ? (category_map()[$p['category_id']] ?? null) : null;
        if (!$p || !$cat || (int) $cat['is_open'] !== 1) {
            $errors['cart'] = 'Ada layanan di keranjang yang sudah ditutup. Hapus lalu lanjut lagi.';
            break;
        }
    }
    $needsGameId = false;
    foreach ($state['lines'] as $l) {
        $p = product_by_id((int) $l['product_id']);
        if ($p && $p['category_id'] === 'game') {
            $needsGameId = true;
            $saved = $l['form'] ?? [];
            if (mb_strlen((string) ($saved['game_id'] ?? '')) < 3 && mb_strlen($gameId) < 3) {
                $errors['game_id'] = 'Data game wajib diisi untuk setiap produk top up di keranjang.';
                break;
            }
        }
    }
    if ($errors) {
        checkout_respond(['ok' => false, 'error' => reset($errors), 'errors' => $errors], 422);
    }

    $result = place_order($state, $name, $phone, $note, $payment, $gameId);
    cart_clear();
    checkout_respond($result);
}

/** Checkout modal per produk: tidak menyentuh keranjang. */
function handle_checkout_direct(): never
{
    if (!throttle('checkout', 30, 60)) {
        checkout_respond(['ok' => false, 'error' => 'Terlalu banyak percobaan checkout. Tunggu sebentar.'], 429);
    }

    $name  = post_str('name', 80);
    $phoneRaw = post_str('phone', 30);
    $note  = post_str('note', 400);
    $payment = post_str('payment', 40);
    $gameId  = post_str('game_id', 120);
    $variantId = post_int('variant_id');
    $qty = post_int('qty', 1);

    $errors = [];
    if (mb_strlen($name) < 2) {
        $errors['name'] = 'Nama minimal 2 karakter.';
    }
    $phone = normalize_phone($phoneRaw);
    if ($phone === null) {
        $errors['phone'] = 'Nomor WhatsApp tidak valid (contoh: 0821xxxxxxxx).';
    }
    $allowedPayments = array_filter(array_map('trim', explode(',', (string) setting('payments', 'QRIS,DANA / E-Wallet,Transfer Bank'))));
    if ($payment !== '' && !in_array($payment, $allowedPayments, true)) {
        $payment = $allowedPayments ? reset($allowedPayments) : '';
    }

    $state = single_variant_state($variantId, $qty);
    if (!$state) {
        $errors['cart'] = 'Produk tidak tersedia atau kategori sedang tutup.';
    } else {
        $p = product_by_id((int) $state['lines'][0]['product_id']);
        if ($p && $p['category_id'] === 'game' && mb_strlen($gameId) < 3) {
            $errors['game_id'] = 'ID game / username wajib diisi untuk top up.';
        }
    }
    if ($errors) {
        checkout_respond(['ok' => false, 'error' => reset($errors), 'errors' => $errors], 422);
    }

    checkout_respond(place_order($state, $name, $phone, $note, $payment, $gameId));
}

function wa_message(array $order): string
{
    $lines = [];
    $lines[] = 'Halo Admin Bbylaa Store, saya baru saja checkout di website.';
    $lines[] = '';
    $lines[] = '*Kode Pesanan:* ' . $order['code'];
    $lines[] = '';
    $lines[] = '*Rincian Pesanan:*';
    foreach ($order['items'] as $i => $it) {
        $harga = $it['price_max'] !== null
            ? rupiah((int) $it['unit_price']) . ' – ' . rupiah((int) $it['price_max'])
            : rupiah((int) $it['unit_price']);
        $lines[] = ($i + 1) . '. ' . $it['product_name'];
        $lines[] = '   Paket: ' . $it['variant_label'];
        $lines[] = '   ' . $it['qty'] . 'x @ ' . $harga;
        $lines[] = '   Subtotal: ' . rupiah((int) $it['subtotal']);
    }
    $lines[] = '';
    $lines[] = '*Total:* ' . rupiah((int) $order['total']);
    $lines[] = '';
    $lines[] = '*Data Pemesan:*';
    $lines[] = '- Nama: ' . $order['customer_name'];
    $lines[] = '- WA: ' . $order['customer_phone'];
    if (!empty($order['payment'])) {
        $lines[] = '- Pembayaran: ' . $order['payment'];
    }
    if (!empty($order['note'])) {
        $lines[] = '- Catatan: ' . $order['note'];
    }
    $lines[] = '';
    $lines[] = 'Pesanan ini sudah tercatat di sistem. Mohon info instruksi pembayarannya ya admin. Terima kasih!';
    return implode("\n", $lines);
}

function handle_track(): never
{
    if (!throttle('track', 40, 60)) {
        flash('error', 'Terlalu banyak pencarian. Tunggu sebentar.');
        redirect('/lacak');
    }
    $code = strtoupper(post_str('code', 30));
    if ($code === '') {
        flash('error', 'Masukkan kode pesanan.');
        redirect('/lacak');
    }
    redirect('/lacak?kode=' . urlencode($code));
}

// ---------------------------------------------------------------------- admin
function handle_admin_login(): never
{
    if (!throttle('admin_login', 8, 300)) {
        flash('error', 'Terlalu banyak percobaan login. Coba lagi dalam 5 menit.');
        redirect('/admin/login');
    }

    $username = post_str('username', 60);
    $password = (string) ($_POST['password'] ?? '');

    $st = db()->prepare('SELECT * FROM admin_users WHERE username = ?');
    $st->execute([$username]);
    $user = $st->fetch();

    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        audit('admin.login.fail', $username, 'guest');
        flash('error', 'Username atau password salah.');
        redirect('/admin/login');
    }

    if (password_needs_rehash((string) $user['password_hash'], PASSWORD_ARGON2ID)) {
        db()->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_ARGON2ID), $user['id']]);
    }

    start_session();
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $user['id'];
    throttle_reset('admin_login');
    audit('admin.login.ok', $username, $username);

    redirect('/admin/pesanan');
}

function handle_admin_logout(): never
{
    start_session();
    $who = admin_user()['username'] ?? 'unknown';
    $_SESSION = [];
    session_destroy();
    audit('admin.logout', '', $who);
    redirect('/admin/login');
}

function handle_admin_status(): never
{
    $admin = require_admin();
    if (!wants_json()) {
        http_response_code(415);
        json_response(['ok' => false, 'error' => 'Butuh X-Requested-With.'], 415);
    }

    $id = post_int('order_id');
    $status = post_str('status', 20);
    if (!isset(ORDER_STATUSES[$status])) {
        json_response(['ok' => false, 'error' => 'Status tidak dikenal.'], 422);
    }

    $st = db()->prepare('SELECT code, status FROM orders WHERE id = ?');
    $st->execute([$id]);
    $order = $st->fetch();
    if (!$order) {
        json_response(['ok' => false, 'error' => 'Pesanan tidak ditemukan.'], 404);
    }

    db()->prepare('UPDATE orders SET status = ?, updated_at = ? WHERE id = ?')
        ->execute([$status, now(), $id]);
    audit('order.status', $order['code'] . ': ' . $order['status'] . ' → ' . $status, $admin['username']);

    json_response(['ok' => true, 'status' => $status, 'label' => ORDER_STATUSES[$status]]);
}

function handle_admin_note(): never
{
    $admin = require_admin();
    $id = post_int('order_id');
    $note = post_str('admin_note', 500);

    $st = db()->prepare('SELECT code FROM orders WHERE id = ?');
    $st->execute([$id]);
    if (!$st->fetchColumn()) {
        flash('error', 'Pesanan tidak ditemukan.');
        redirect('/admin/pesanan');
    }

    db()->prepare('UPDATE orders SET admin_note = ?, updated_at = ? WHERE id = ?')
        ->execute([$note, now(), $id]);
    audit('order.note', (string) $id, $admin['username']);
    flash('ok', 'Catatan internal disimpan.');
    redirect('/admin/pesanan/' . $id);
}

/**
 * Pindahkan satu baris kategori/subkategori naik/turun, lalu normalisasi
 * semua nilai sort (10, 20, 30, ...) agar urutan selalu deterministik.
 * Untuk subkategori, pergerakan dibatasi dalam kategori induknya.
 */
function admin_reorder(string $table, string $id, string $direction): void
{
    if (!in_array($table, ['categories', 'subcategories'], true)) {
        return;
    }
    $where = '';
    $args = [];
    if ($table === 'subcategories') {
        $parent = db()->prepare('SELECT category_id FROM subcategories WHERE id = ?');
        $parent->execute([$id]);
        $catId = $parent->fetchColumn();
        if ($catId === false) {
            return;
        }
        $where = ' WHERE category_id = ?';
        $args = [$catId];
    }
    $st = db()->prepare("SELECT id FROM {$table}{$where} ORDER BY sort, id");
    $st->execute($args);
    $rows = array_map('strval', $st->fetchAll(PDO::FETCH_COLUMN));
    $pos = array_search($id, $rows, true);
    if ($pos === false) {
        return;
    }
    $swap = $direction === 'up' ? $pos - 1 : $pos + 1;
    if ($swap >= 0 && $swap < count($rows)) {
        [$rows[$pos], $rows[$swap]] = [$rows[$swap], $rows[$pos]];
    }
    $upd = db()->prepare("UPDATE {$table} SET sort = ? WHERE id = ?");
    foreach ($rows as $i => $rid) {
        $upd->execute([($i + 1) * 10, $rid]);
    }
}

function handle_admin_category(): never
{
    $admin = require_admin();
    $action = post_str('action', 20) ?: 'toggle';

    if ($action === 'save') {
        $name = post_str('name', 60);
        $emoji = trim(post_str('emoji', 8));
        $idInput = strtolower(post_str('id', 40));
        $sortInput = trim((string) ($_POST['sort'] ?? ''));
        $navGroup = trim((string) ($_POST['nav_group'] ?? ''));
        $navSortInput = trim((string) ($_POST['nav_sort'] ?? ''));
        $allowedNav = ['', 'apk', 'game', 'joki', 'handmade'];
        if (!in_array($navGroup, $allowedNav, true)) {
            $navGroup = '';
        }
        if ($name === '') {
            flash('error', 'Nama kategori wajib diisi dulu ya.');
            redirect('/admin/pengaturan?tab=kategori');
        }
        if ($idInput !== '' && !valid_slug($idInput)) {
            flash('error', "Alamat halaman '{$idInput}' tidak valid. Kosongkan saja - alamat dibuat otomatis dari nama.");
            redirect('/admin/pengaturan?tab=kategori');
        }
        $st = db()->prepare('SELECT COUNT(*) FROM categories WHERE id = ?');
        $st->execute([$idInput]);
        if ($idInput !== '' && (int) $st->fetchColumn() > 0) {
            if ($sortInput !== '') {
                db()->prepare('UPDATE categories SET name = ?, emoji = ?, sort = ?, nav_group = ?, nav_sort = ? WHERE id = ?')
                    ->execute([$name, $emoji, (int) $sortInput, $navGroup, $navSortInput !== '' ? (int) $navSortInput : 0, $idInput]);
            } else {
                db()->prepare('UPDATE categories SET name = ?, emoji = ?, nav_group = ?, nav_sort = ? WHERE id = ?')
                    ->execute([$name, $emoji, $navGroup, $navSortInput !== '' ? (int) $navSortInput : 0, $idInput]);
            }
            audit('category.update', $idInput . ' → ' . $name, $admin['username']);
            flash('ok', "Kategori \"{$name}\" disimpan.");
        } else {
            $id = $idInput !== '' ? $idInput : unique_slug(slugify($name), 'categories');
            $sort = $sortInput !== ''
                ? (int) $sortInput
                : ((int) db()->query('SELECT COALESCE(MAX(sort), 0) FROM categories')->fetchColumn() + 10);
            $navSort = $navSortInput !== ''
                ? (int) $navSortInput
                : ((int) db()->query('SELECT COALESCE(MAX(nav_sort), 0) FROM categories')->fetchColumn() + 10);
            db()->prepare("INSERT INTO categories (id, name, emoji, sort, is_open, nav_group, nav_sort) VALUES (?,?,?,?,1,?,?)")
                ->execute([$id, $name, $emoji, $sort, $navGroup, $navSort]);
            audit('category.create', $id . ' → ' . $name, $admin['username']);
            flash('ok', "Kategori \"{$name}\" ditambahkan di posisi terakhir.");
        }
        redirect('/admin/pengaturan?tab=kategori');
    }

    if ($action === 'nav_toggle') {
        $id = post_str('id', 40);
        $grp = trim((string) ($_POST['nav_group'] ?? ''));
        $allowedNav = ['', 'apk', 'game', 'joki', 'handmade'];
        if (!in_array($grp, $allowedNav, true)) {
            $grp = '';
        }
        if ($id === '' || $grp === '') {
            json_response(['ok' => false, 'error' => 'Data tidak lengkap.'], 422);
        }
        $st = db()->prepare('SELECT name, nav_group FROM categories WHERE id = ?');
        $st->execute([$id]);
        $cur = $st->fetch();
        if ($cur === false) {
            json_response(['ok' => false, 'error' => 'Kategori tidak ditemukan.'], 404);
        }
        $next = ((string) $cur['nav_group'] === $grp) ? '' : $grp;
        $ns = ((int) db()->query('SELECT COALESCE(MAX(nav_sort), 0) FROM categories')->fetchColumn() + 10);
        db()->prepare('UPDATE categories SET nav_group = ?, nav_sort = ? WHERE id = ?')
            ->execute([$next, $ns, $id]);
        audit('category.nav_toggle', $cur['name'] . ' → ' . ($next === '' ? 'keluar grup' : 'grup ' . $next), $admin['username']);
        json_response([
            'ok' => true,
            'nav_group' => $next,
            'label' => $next === '' ? 'Tanpa grup' : 'Grup: ' . $next,
        ]);
    }

    if ($action === 'all_open' || $action === 'all_close') {
        $open = $action === 'all_open' ? 1 : 0;
        db()->exec('UPDATE categories SET is_open = ' . $open);
        audit('category.toggle_all', $open ? 'Semua kategori dibuka' : 'Semua kategori ditutup', $admin['username']);
        flash('ok', $open
            ? 'Toko DIBUKA - semua kategori tampil lagi.'
            : 'Toko DITUTUP - pembeli akan melihat pesan "Toko sedang tutup".');
        redirect('/admin/pengaturan?tab=toko');
    }

    if ($action === 'move') {
        $id = post_str('id', 40);
        $dir = post_str('direction', 4) === 'up' ? 'up' : 'down';
        admin_reorder('categories', $id, $dir);
        audit('category.move', $id . ' → ' . $dir, $admin['username']);
        flash('ok', 'Posisi kategori dipindahkan. Urutan lain dirapikan otomatis.');
        redirect('/admin/pengaturan?tab=kategori');
    }

    if ($action === 'delete') {
        $id = post_str('id', 40);
        $st = db()->prepare('SELECT name FROM categories WHERE id = ?');
        $st->execute([$id]);
        $name = $st->fetchColumn();
        if ($name === false) {
            flash('error', 'Kategori tidak ditemukan.');
            redirect('/admin/pengaturan?tab=kategori');
        }
        $st = db()->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
        $st->execute([$id]);
        $prodCount = (int) $st->fetchColumn();
        if ($prodCount > 0) {
            flash('error', "Kategori \"{$name}\" masih dipakai {$prodCount} produk. Pindahkan produknya dulu ya (menu Produk & Stok).");
            redirect('/admin/pengaturan?tab=kategori');
        }
        db()->prepare('DELETE FROM subcategories WHERE category_id = ?')->execute([$id]);
        db()->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
        audit('category.delete', $name, $admin['username']);
        flash('ok', "Kategori \"{$name}\" dihapus.");
        redirect('/admin/pengaturan?tab=kategori');
    }

    // Default: sakelar buka/tutup (dipakai JS admin, respons JSON).
    $id = post_str('category_id', 40);
    $open = post_int('is_open') === 1 ? 1 : 0;

    $st = db()->prepare('SELECT name FROM categories WHERE id = ?');
    $st->execute([$id]);
    $name = $st->fetchColumn();
    if ($name === false) {
        json_response(['ok' => false, 'error' => 'Kategori tidak ditemukan.'], 404);
    }

    db()->prepare('UPDATE categories SET is_open = ? WHERE id = ?')->execute([$open, $id]);
    audit('category.toggle', $name . ' → ' . ($open ? 'buka' : 'tutup'), $admin['username']);

    json_response(['ok' => true, 'is_open' => $open, 'label' => $open ? 'Buka' : 'Tutup']);
}

function handle_admin_subcategory(): never
{
    $admin = require_admin();
    $action = post_str('action', 20) ?: 'toggle';

    if ($action === 'save') {
        $catId = post_str('category_id', 40);
        $name = post_str('name', 60);
        $emoji = trim(post_str('emoji', 8));
        $idInput = strtolower(post_str('id', 40));
        $sortInput = trim((string) ($_POST['sort'] ?? ''));
        if ($name === '') {
            flash('error', 'Nama subkategori wajib diisi dulu ya.');
            redirect('/admin/pengaturan?tab=sub');
        }
        $st = db()->prepare('SELECT name FROM categories WHERE id = ?');
        $st->execute([$catId]);
        if ($st->fetchColumn() === false) {
            flash('error', 'Kategori induk tidak ditemukan.');
            redirect('/admin/pengaturan?tab=sub');
        }
        if ($idInput !== '' && !valid_slug($idInput)) {
            flash('error', "Alamat subkategori '{$idInput}' tidak valid. Kosongkan saja - dibuat otomatis dari nama.");
            redirect('/admin/pengaturan?tab=sub');
        }
        $id = $idInput;
        if ($id === '') {
            $id = unique_slug(slugify($name), 'subcategories');
        }
        $st = db()->prepare('SELECT category_id FROM subcategories WHERE id = ?');
        $st->execute([$id]);
        $oldCat = $st->fetchColumn();
        if ($oldCat !== false) {
            if ($oldCat !== $catId) {
                flash('error', "Subkategori \"{$name}\" milik kategori lain. Hapus dulu, lalu buat ulang di kategori ini.");
                redirect('/admin/pengaturan?tab=sub');
            }
            if ($sortInput !== '') {
                db()->prepare('UPDATE subcategories SET name = ?, emoji = ?, sort = ? WHERE id = ?')
                    ->execute([$name, $emoji, (int) $sortInput, $id]);
            } else {
                db()->prepare('UPDATE subcategories SET name = ?, emoji = ? WHERE id = ?')
                    ->execute([$name, $emoji, $id]);
            }
            audit('subcategory.update', $id . ' → ' . $name, $admin['username']);
            flash('ok', "Subkategori \"{$name}\" disimpan.");
        } else {
            $sort = $sortInput !== ''
                ? (int) $sortInput
                : ((int) db()->query('SELECT COALESCE(MAX(sort), 0) FROM subcategories')->fetchColumn() + 10);
            db()->prepare('INSERT INTO subcategories (id, category_id, name, emoji, sort, is_open) VALUES (?,?,?,?,?,1)')
                ->execute([$id, $catId, $name, $emoji, $sort]);
            audit('subcategory.create', $catId . '/' . $id . ' → ' . $name, $admin['username']);
            flash('ok', "Subkategori \"{$name}\" ditambahkan.");
        }
        redirect('/admin/pengaturan?tab=sub');
    }

    if ($action === 'move') {
        $id = post_str('id', 40);
        $dir = post_str('direction', 4) === 'up' ? 'up' : 'down';
        admin_reorder('subcategories', $id, $dir);
        audit('subcategory.move', $id . ' → ' . $dir, $admin['username']);
        flash('ok', 'Posisi subkategori dipindahkan.');
        redirect('/admin/pengaturan?tab=sub');
    }

    if ($action === 'delete') {
        $id = post_str('id', 40);
        $st = db()->prepare('SELECT name FROM subcategories WHERE id = ?');
        $st->execute([$id]);
        $name = $st->fetchColumn();
        if ($name === false) {
            flash('error', 'Subkategori tidak ditemukan.');
            redirect('/admin/pengaturan?tab=sub');
        }
        $st = db()->prepare('SELECT COUNT(*) FROM products WHERE subcategory_id = ?');
        $st->execute([$id]);
        $prodCount = (int) $st->fetchColumn();
        if ($prodCount > 0) {
            flash('error', "Subkategori \"{$name}\" masih dipakai {$prodCount} produk. Lepas dari produknya dulu ya (menu Produk & Stok).");
            redirect('/admin/pengaturan?tab=sub');
        }
        db()->prepare('DELETE FROM subcategories WHERE id = ?')->execute([$id]);
        audit('subcategory.delete', $name, $admin['username']);
        flash('ok', "Subkategori \"{$name}\" dihapus.");
        redirect('/admin/pengaturan?tab=sub');
    }

    // Default: sakelar buka/tutup (respons JSON untuk JS admin).
    $id = post_str('subcategory_id', 40);
    $open = post_int('is_open') === 1 ? 1 : 0;
    $st = db()->prepare('SELECT name FROM subcategories WHERE id = ?');
    $st->execute([$id]);
    $name = $st->fetchColumn();
    if ($name === false) {
        json_response(['ok' => false, 'error' => 'Subkategori tidak ditemukan.'], 404);
    }
    db()->prepare('UPDATE subcategories SET is_open = ? WHERE id = ?')->execute([$open, $id]);
    audit('subcategory.toggle', $name . ' → ' . ($open ? 'buka' : 'tutup'), $admin['username']);
    json_response(['ok' => true, 'is_open' => $open, 'label' => $open ? 'Buka' : 'Tutup']);
}

function handle_admin_product_save(): never
{
    $admin = require_admin();
    $id = post_int('product_id');
    $product = product_by_id($id, true);
    if (!$product) {
        flash('error', 'Produk tidak ditemukan.');
        redirect('/admin/produk');
    }

    $name = post_str('name', 120);
    if (mb_strlen($name) < 2) {
        flash('error', 'Nama produk minimal 2 karakter.');
        redirect('/admin/produk?edit=' . $id);
    }

    // Pindah kategori (opsional): bila berubah, subkategori direset.
    $catId = post_str('category_id', 40);
    if ($catId !== '' && $catId !== $product['category_id']) {
        $catRow = null;
        foreach (categories_all() as $c) {
            if ($c['id'] === $catId) {
                $catRow = $c;
                break;
            }
        }
        if ($catRow) {
            db()->prepare('UPDATE products SET category_id = ?, category_name = ? WHERE id = ?')
                ->execute([$catId, $catRow['name'], $id]);
            $product['category_id'] = $catId;
        }
    }

    // Subkategori opsional; harus milik kategori yang sama dengan produk.
    $subId = post_str('subcategory_id', 40);
    if ($subId !== '') {
        $st = db()->prepare('SELECT category_id FROM subcategories WHERE id = ?');
        $st->execute([$subId]);
        if ($st->fetchColumn() !== $product['category_id']) {
            $subId = '';
        }
    }

    db()->prepare('UPDATE products SET name = ?, badge = ?, is_active = ?, subcategory_id = ? WHERE id = ?')
        ->execute([$name, post_str('badge', 40), post_int('is_active') === 1 ? 1 : 0, $subId !== '' ? $subId : null, $id]);

    // Harga per varian: hanya field yang dikirim yang diubah.
    $prices = $_POST['price'] ?? [];
    if (is_array($prices)) {
        $upd = db()->prepare('UPDATE variants SET price = ?, price_max = ? WHERE id = ? AND product_id = ?');
        foreach ($prices as $vid => $price) {
            $vid = (int) $vid;
            if ($vid <= 0) {
                continue;
            }
            $p = max(0, (int) $price);
            $maxKey = 'price_max_' . $vid;
            $max = isset($_POST[$maxKey]) && $_POST[$maxKey] !== '' ? max(0, (int) $_POST[$maxKey]) : null;
            if ($max !== null && $max < $p) {
                $max = $p;
            }
            $upd->execute([$p, $max, $vid, $id]);
        }
    }

    audit('product.update', $product['name'] . ' → ' . $name, $admin['username']);
    flash('ok', 'Produk diperbarui.');
    redirect('/admin/produk?edit=' . $id);
}

/**
 * Tambah produk baru ke kategori mana pun.
 * Satu transaksi: produk + varian pertama; audit dicatat sekali.
 */
function handle_admin_product_create(): never
{
    $admin = require_admin();

    $catId = post_str('category_id', 40);
    $catRow = null;
    foreach (categories_all() as $c) {
        if ($c['id'] === $catId) {
            $catRow = $c;
            break;
        }
    }
    if (!$catRow) {
        flash('error', 'Pilih kategori untuk produk baru.');
        redirect('/admin/produk');
    }

    $name = post_str('name', 120);
    if (mb_strlen($name) < 2) {
        flash('error', 'Nama produk minimal 2 karakter.');
        redirect('/admin/produk');
    }

    $subId = post_str('subcategory_id', 40);
    if ($subId !== '') {
        $st = db()->prepare('SELECT category_id FROM subcategories WHERE id = ?');
        $st->execute([$subId]);
        if ($st->fetchColumn() !== $catId) {
            $subId = '';
        }
    }

    $isQuote = post_int('is_quote') === 1 ? 1 : 0;
    $label = post_str('variant_label', 60);
    if ($label === '') {
        $label = 'Default';
    }
    $price = $isQuote ? 0 : max(0, post_int('variant_price'));
    $maxRaw = post_str('variant_price_max', 12);
    $max = ($isQuote || $maxRaw === '') ? null : max(0, (int) $maxRaw);
    if ($max !== null && $max < $price) {
        $max = $price;
    }
    $stockRaw = post_str('variant_stock', 12);
    $stock = $stockRaw === '' ? null : max(0, (int) $stockRaw);

    $pdo = db();
    $sort = (int) $pdo->query('SELECT COALESCE(MAX(sort),0) + 10 FROM products WHERE category_id = ' . $pdo->quote($catId))->fetchColumn();

    $pdo->prepare(
        'INSERT INTO products (category_id, category_name, name, subtext, description, features, images,
                               badge, badge_tone, accent, icon, is_quote, is_active, subcategory_id, sort)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
    )->execute([
        $catId, $catRow['name'], $name,
        post_str('subtext', 80), post_str('description', 2000),
        lines_to_json(post_str('features', 2000)), '[]',
        post_str('badge', 40), 'pink', $catRow['accent'] ?? 'pink',
        post_str('icon', 16), $isQuote, 1, $subId !== '' ? $subId : null, $sort,
    ]);
    $pid = (int) $pdo->lastInsertId();

    $pdo->prepare('INSERT INTO variants (product_id, label, price, price_max, stock, sort) VALUES (?,?,?,?,?,10)')
        ->execute([$pid, $label, $price, $max, $stock]);

    audit('product.create', $name . ' @ ' . $catRow['name'], $admin['username']);
    flash('ok', 'Produk "' . $name . '" ditambahkan ke ' . $catRow['name'] . '.');
    redirect('/admin/produk?edit=' . $pid);
}

/**
 * Hapus produk: permanen bila belum pernah dipesan, nonaktifkan bila
 * pernah dipesan agar riwayat pesanan & pembukuan tidak hilang.
 */
function handle_admin_product_delete(): never
{
    $admin = require_admin();
    $id = post_int('product_id');
    $product = product_by_id($id, true);
    if (!$product) {
        flash('error', 'Produk tidak ditemukan.');
        redirect('/admin/produk');
    }

    $st = db()->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = ?');
    $st->execute([$id]);
    $used = (int) $st->fetchColumn();

    if ($used > 0) {
        db()->prepare('UPDATE products SET is_active = 0 WHERE id = ?')->execute([$id]);
        audit('product.deactivate', $product['name'] . ' (' . $used . ' item pesanan)', $admin['username']);
        flash('ok', 'Produk "' . $product['name'] . '" pernah dipesan → dinonaktifkan (riwayat pesanan tetap aman).');
    } else {
        db()->prepare('DELETE FROM variants WHERE product_id = ?')->execute([$id]);
        db()->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
        audit('product.delete', $product['name'], $admin['username']);
        flash('ok', 'Produk "' . $product['name'] . '" dihapus permanen.');
    }
    redirect('/admin/produk');
}

/** Tambah varian ke produk yang sudah ada. */
function handle_admin_variant_add(): never
{
    $admin = require_admin();
    $pid = post_int('product_id');
    $product = product_by_id($pid, true);
    if (!$product) {
        flash('error', 'Produk tidak ditemukan.');
        redirect('/admin/produk');
    }

    $label = post_str('label', 60);
    if ($label === '') {
        flash('error', 'Nama paket/varian wajib diisi.');
        redirect('/admin/produk?edit=' . $pid);
    }
    $st = db()->prepare('SELECT COUNT(*) FROM variants WHERE product_id = ? AND label = ?');
    $st->execute([$pid, $label]);
    if ((int) $st->fetchColumn() > 0) {
        flash('error', 'Paket "' . $label . '" sudah ada di produk ini.');
        redirect('/admin/produk?edit=' . $pid);
    }

    $price = max(0, post_int('price'));
    $maxRaw = post_str('price_max', 12);
    $max = $maxRaw === '' ? null : max(0, (int) $maxRaw);
    if ($max !== null && $max < $price) {
        $max = $price;
    }
    $stockRaw = post_str('stock', 12);
    $stock = $stockRaw === '' ? null : max(0, (int) $stockRaw);

    $sort = (int) db()->query('SELECT COALESCE(MAX(sort),0) + 10 FROM variants WHERE product_id = ' . (int) $pid)->fetchColumn();
    db()->prepare('INSERT INTO variants (product_id, label, price, price_max, stock, sort) VALUES (?,?,?,?,?,?)')
        ->execute([$pid, $label, $price, $max, $stock, $sort]);

    audit('variant.add', $product['name'] . ': ' . $label, $admin['username']);
    flash('ok', 'Paket "' . $label . '" ditambahkan.');
    redirect('/admin/produk?edit=' . $pid);
}

/** Hapus varian (minimal satu varian harus tersisa). */
function handle_admin_variant_delete(): never
{
    $admin = require_admin();
    $vid = post_int('variant_id');
    $st = db()->prepare('SELECT v.*, p.name AS product_name FROM variants v JOIN products p ON p.id = v.product_id WHERE v.id = ?');
    $st->execute([$vid]);
    $variant = $st->fetch();
    if (!$variant) {
        flash('error', 'Paket tidak ditemukan.');
        redirect('/admin/produk');
    }
    $pid = (int) $variant['product_id'];

    $cnt = db()->prepare('SELECT COUNT(*) FROM variants WHERE product_id = ?');
    $cnt->execute([$pid]);
    if ((int) $cnt->fetchColumn() <= 1) {
        flash('error', 'Minimal satu paket harus tersisa di produk ini.');
        redirect('/admin/produk?edit=' . $pid);
    }

    // Varian yang pernah dipesan tetap dihapus? Tidak: nonaktifkan demi riwayat.
    $used = db()->prepare('SELECT COUNT(*) FROM order_items WHERE variant_id = ?');
    $used->execute([$vid]);
    if ((int) $used->fetchColumn() > 0) {
        db()->prepare('UPDATE variants SET is_active = 0 WHERE id = ?')->execute([$vid]);
        audit('variant.deactivate', $variant['product_name'] . ': ' . $variant['label'], $admin['username']);
        flash('ok', 'Paket pernah dipesan → dinonaktifkan (riwayat aman).');
    } else {
        db()->prepare('DELETE FROM variants WHERE id = ?')->execute([$vid]);
        audit('variant.delete', $variant['product_name'] . ': ' . $variant['label'], $admin['username']);
        flash('ok', 'Paket "' . $variant['label'] . '" dihapus.');
    }
    redirect('/admin/produk?edit=' . $pid);
}

function handle_admin_stock(): never
{
    $admin = require_admin();
    $vid = post_int('variant_id');
    $raw = post_str('stock', 20);

    $st = db()->prepare(
        'SELECT v.id, v.label, p.name FROM variants v
         JOIN products p ON p.id = v.product_id WHERE v.id = ?'
    );
    $st->execute([$vid]);
    $row = $st->fetch();
    if (!$row) {
        json_response(['ok' => false, 'error' => 'Varian tidak ditemukan.'], 404);
    }

    // Kosong = stok tak terbatas (digital). Angka = batas stok.
    $stock = ($raw === '' || strtolower($raw) === 'unlimited') ? null : max(0, (int) $raw);
    db()->prepare('UPDATE variants SET stock = ? WHERE id = ?')->execute([$stock, $vid]);
    audit('variant.stock', $row['name'] . ' / ' . $row['label'] . ' = ' . ($stock ?? 'unlimited'), $admin['username']);

    json_response([
        'ok'    => true,
        'stock' => $stock,
        'label' => $stock === null ? 'Tersedia' : ($stock > 0 ? $stock . ' tersisa' : 'Habis'),
    ]);
}

function handle_admin_settings(): never
{
    $admin = require_admin();
    $fields = ['store_name', 'store_tagline', 'admin_whatsapp', 'wa_channel_url', 'testi_url', 'marquee_text', 'store_closed_msg'];
    foreach (nav_groups() as $gid => $_g) {
        $fields[] = 'nav_group_' . $gid . '_name';
        $fields[] = 'nav_group_' . $gid . '_emoji';
    }
    $fields[] = 'nav_apk_members';

    $saved = [];
    foreach ($fields as $f) {
        // Tab Toko dan tab Baris 1 memakai endpoint yang sama tapi form
        // terpisah: hanya field yang benar-benar dikirim yang ditulis,
        // supaya menyimpan label grup tidak mengosongkan field toko lain.
        if (!array_key_exists($f, $_POST)) {
            continue;
        }
        $v = post_str($f, 400);
        if ($f === 'admin_whatsapp') {
            $n = normalize_phone($v);
            if ($n === null) {
                flash('error', 'Nomor WhatsApp admin tidak valid.');
                redirect('/admin/pengaturan');
            }
            $v = wa_number($n);
        }
        setting_set($f, $v);
        $saved[] = $f;
    }

    audit('settings.update', implode(',', $saved), $admin['username']);
    flash('ok', 'Pengaturan disimpan.');
    redirect('/admin/pengaturan');
}


// ------------------------------------------------------------- background toko
function handle_admin_background_upload(): never
{
    $admin = require_admin();
    $file = $_FILES['bg_file'] ?? null;

    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
        flash('error', 'Pilih file gambar terlebih dahulu.');
        redirect('/admin/background');
    }
    if ((int) ($file['size'] ?? 0) > 5 * 1024 * 1024) {
        flash('error', 'Ukuran gambar maksimal 5 MB.');
        redirect('/admin/background');
    }

    $tmp = (string) $file['tmp_name'];
    $info = @getimagesize($tmp);
    $mime = is_array($info) ? (string) ($info['mime'] ?? '') : '';
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? '';
    if ($ext === '') {
        flash('error', 'Format harus JPG, PNG, atau WebP.');
        redirect('/admin/background');
    }

    $dir = backgrounds_dir();
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
        flash('error', 'Folder background tidak bisa dibuat.');
        redirect('/admin/background');
    }
    $name = 'bg-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($tmp, $dir . '/' . $name)) {
        flash('error', 'Gagal menyimpan gambar.');
        redirect('/admin/background');
    }

    $label = post_str('bg_label', 80);
    if ($label === '') {
        $label = basename((string) ($file['name'] ?? $name));
    }
    db()->prepare(
        'INSERT INTO backgrounds (filename, original_name, mime, size, created_at, is_active)
         VALUES (?, ?, ?, ?, ?, 0)'
    )->execute([$name, $label, $mime, (int) $file['size'], now()]);

    audit('background.upload', $label, $admin['username']);
    flash('ok', 'Background tersimpan di riwayat. Klik "Pakai" untuk mengaktifkannya.');
    redirect('/admin/background');
}

function handle_admin_background_activate(): never
{
    $admin = require_admin();
    $id = post_int('background_id');
    $st = db()->prepare('SELECT filename, original_name FROM backgrounds WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        flash('error', 'Background tidak ditemukan.');
        redirect('/admin/background');
    }
    db()->exec('UPDATE backgrounds SET is_active = 0');
    db()->prepare('UPDATE backgrounds SET is_active = 1 WHERE id = ?')->execute([$id]);
    setting_set('bg_plain', '0');
    audit('background.activate', (string) $row['original_name'], $admin['username']);
    flash('ok', 'Background aktif diperbarui.');
    redirect('/admin/background');
}

function handle_admin_background_plain(): never
{
    $admin = require_admin();
    setting_set('bg_plain', '1');
    audit('background.plain', 'background polos', $admin['username']);
    flash('ok', 'Background polos dipakai — tanpa gambar.');
    redirect('/admin/background');
}

function handle_admin_background_delete(): never
{
    $admin = require_admin();
    $id = post_int('background_id');
    $st = db()->prepare('SELECT filename, original_name, is_active FROM backgrounds WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        flash('error', 'Background tidak ditemukan.');
        redirect('/admin/background');
    }
    if ((int) $row['is_active'] === 1) {
        flash('error', 'Background yang sedang dipakai tidak bisa dihapus. Aktifkan yang lain dulu.');
        redirect('/admin/background');
    }
    $file = backgrounds_dir() . '/' . basename((string) $row['filename']);
    if (is_file($file)) {
        @unlink($file);
    }
    db()->prepare('DELETE FROM backgrounds WHERE id = ?')->execute([$id]);
    audit('background.delete', (string) $row['original_name'], $admin['username']);
    flash('ok', 'Background dihapus dari riwayat.');
    redirect('/admin/background');
}

// ------------------------------------------------------------- banner beranda
function handle_admin_banner_upload(): never
{
    $admin = require_admin();
    $file = $_FILES['banner_file'] ?? null;

    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
        flash('error', 'Pilih file gambar terlebih dahulu.');
        redirect('/admin/banner');
    }
    if ((int) ($file['size'] ?? 0) > 5 * 1024 * 1024) {
        flash('error', 'Ukuran gambar maksimal 5 MB.');
        redirect('/admin/banner');
    }

    $tmp = (string) $file['tmp_name'];
    $info = @getimagesize($tmp);
    $mime = is_array($info) ? (string) ($info['mime'] ?? '') : '';
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? '';
    if ($ext === '') {
        flash('error', 'Format harus JPG, PNG, atau WebP.');
        redirect('/admin/banner');
    }
    if (is_array($info) && ((int) $info[0] < 600 || (int) $info[1] < 300)) {
        flash('error', 'Ukuran banner terlalu kecil (minimal 600×300 px, disarankan 1200×673).');
        redirect('/admin/banner');
    }

    $dir = banners_dir();
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
        flash('error', 'Folder banner tidak bisa dibuat.');
        redirect('/admin/banner');
    }
    $name = 'banner-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($tmp, $dir . '/' . $name)) {
        flash('error', 'Gagal menyimpan gambar.');
        redirect('/admin/banner');
    }

    $old = (string) setting('home_banner', '');
    setting_set('home_banner', $name);
    // Hanya satu banner aktif; file lama dibersihkan agar folder tidak menumpuk.
    foreach (glob($dir . '/banner-*') ?: [] as $stale) {
        if (basename($stale) !== $name) {
            @unlink($stale);
        }
    }
    $label = post_str('banner_label', 80);
    if ($label === '') {
        $label = basename((string) ($file['name'] ?? $name));
    }
    audit('banner.upload', $label, $admin['username']);
    flash('ok', 'Banner beranda diganti. Muat ulang beranda untuk melihat hasilnya.');
    redirect('/admin/banner');
}

function handle_admin_banner_reset(): never
{
    $admin = require_admin();
    setting_set('home_banner', '');
    foreach (glob(banners_dir() . '/banner-*') ?: [] as $stale) {
        @unlink($stale);
    }
    audit('banner.reset', 'banner bawaan', $admin['username']);
    flash('ok', 'Banner beranda dikembalikan ke bawaan.');
    redirect('/admin/banner');
}

function handle_admin_account(): never
{
    $admin = require_admin();
    start_session();

    $current = (string) ($_POST['current'] ?? '');
    $new     = (string) ($_POST['new'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');

    $st = db()->prepare('SELECT password_hash FROM admin_users WHERE id = ?');
    $st->execute([(int) $admin['id']]);
    $hash = (string) $st->fetchColumn();

    if (!password_verify($current, $hash)) {
        flash('error', 'Password saat ini salah.');
        redirect('/admin/akun');
    }
    if (strlen($new) < 10) {
        flash('error', 'Password baru minimal 10 karakter.');
        redirect('/admin/akun');
    }
    if ($new !== $confirm) {
        flash('error', 'Konfirmasi password tidak sama.');
        redirect('/admin/akun');
    }

    db()->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?')
        ->execute([password_hash($new, PASSWORD_ARGON2ID), (int) $admin['id']]);
    session_regenerate_id(true);
    audit('admin.password', '', $admin['username']);
    flash('ok', 'Password admin diperbarui.');
    redirect('/admin/akun');
}