<?php
/**
 * Halaman katalog.
 *
 * Tampilan mengikuti desain owner (pastel, sticker card, tape, tile, ticket).
 * Semua kait JS lama dipertahankan: data-product-card, data-variant-select
 * (kini di dalam sheet pemilih paket), data-buy-form, data-buy-now,
 * [data-nav-cat], [data-nav-sub], [data-sub-bar].
 *
 * @var array $cats, $products, $subcats, $allSubcats, $openMap, $cart
 * @var string $q, $activeCat, $activeSub, $theme
 */
declare(strict_types=1);

$allOpenCount = 0;
foreach ($openMap as $isOpen) {
    if ($isOpen) {
        $allOpenCount++;
    }
}
$adminWa = setting('admin_whatsapp', '6282318613826');
$storeName = setting('store_name', 'Bbylaa Store');
$storeTagline = setting('store_tagline', 'APK, Joki & Top Up');
$marquee = setting('marquee_text', 'welcome to bbylaa store ~ Happy Shopping, Trusted 100%');
$testiUrl = setting('testi_url', 'https://t.me/testinabilastore');
$waChannel = setting('wa_channel_url', 'https://whatsapp.com/channel/0029VbCfTrxI7BeNl8xXBw1f');
$catNames = [];
foreach ($cats as $c) {
    $catNames[$c['id']] = $c['name'];
}
?>

<header class="sticky top-0 z-40" style="background: var(--surface); border-bottom: 2px solid var(--line)">
    <div class="max-w-7xl mx-auto px-3.5 sm:px-6 py-3 flex items-center justify-between gap-2">

        <a href="/" class="flex items-center gap-2.5 min-w-0">
            <img src="/assets/img/logo-192.jpg" alt="Logo <?= e($storeName) ?>" width="40" height="40"
                 class="w-10 h-10 rounded-full object-cover shrink-0" style="border: 2px solid var(--line)">
            <span class="min-w-0">
                <span class="font-cute font-bold text-base sm:text-xl block leading-none whitespace-nowrap">
                    <?php
                    $parts = preg_split('/\s+/', trim($storeName)) ?: [$storeName];
                    $last = array_pop($parts);
                    if ($parts) {
                        echo e(implode(' ', $parts)) . ' ';
                    }
                    ?>
                    <span class="accent"><?= e($last) ?></span>
                </span>
                <span class="muted text-[10px] sm:text-xs font-bold whitespace-nowrap"><?= e($storeTagline) ?></span>
            </span>
        </a>

        <form action="/" method="get" role="search" class="hidden lg:block flex-1 max-w-sm">
            <label for="q-desktop" class="sr-only">Cari produk</label>
            <input id="q-desktop" type="search" name="q" value="<?= e($q) ?>"
                   placeholder="Cari Canva, ChatGPT, Netflix..." class="field">
        </form>

        <div class="flex items-center gap-2">
            <a href="<?= e($testiUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn hidden md:inline-flex">⭐ Testimoni</a>
            <a href="<?= e($waChannel) ?>" target="_blank" rel="noopener noreferrer" class="btn hidden md:inline-flex">🔔 Saluran</a>

            <button type="button" class="btn btn-icon" data-theme-toggle aria-label="Ganti tema" title="Ganti tema">
                <span data-theme-icon aria-hidden="true">🌙</span>
            </button>

            <button type="button" data-cart-open aria-label="Buka keranjang belanja"
                    class="btn btn-icon relative hidden sm:inline-flex">
                <i data-lucide="shopping-cart" class="w-4 h-4"></i>
                <span data-cart-badge class="<?= ($cart['count'] ?? 0) > 0 ? '' : 'hidden' ?> tag absolute -top-2 -right-2"
                      style="background: var(--btn); color: var(--btn-ink)"><?= (int) ($cart['count'] ?? 0) ?></span>
            </button>

            <a href="https://wa.me/<?= e($adminWa) ?>" target="_blank" rel="noopener noreferrer"
               aria-label="Chat CS via WhatsApp" class="btn btn-primary">
                <i data-lucide="message-circle" class="w-4 h-4"></i> <span>Chat CS</span>
            </a>
        </div>
    </div>

    <form action="/" method="get" role="search" class="px-3.5 pb-3 lg:hidden">
        <label for="q-mobile" class="sr-only">Cari produk</label>
        <input id="q-mobile" type="search" name="q" value="<?= e($q) ?>"
               placeholder="Cari Netflix, Canva, Joki..." class="field">
    </form>
</header>

<div class="relative overflow-hidden py-2 font-cute font-semibold text-sm" style="background: var(--soft); border-bottom: 2px solid var(--line)"
     role="region" aria-label="Info promo">
    <div id="marquee-track" class="marquee-track select-none">
        <?php for ($i = 0; $i < 2; $i++): ?>
            <span class="flex gap-4 pr-4 whitespace-nowrap">
                <span><?= e($marquee) ?></span><span class="accent" aria-hidden="true">♡</span>
            </span>
        <?php endfor; ?>
    </div>
    <button type="button" id="marquee-toggle" aria-pressed="false" aria-label="Jeda teks berjalan"
            class="absolute right-1.5 top-1/2 -translate-y-1/2 w-6 h-6 grid place-items-center rounded-full"
            style="background: var(--surface); border: 2px solid var(--line)">
        <i data-lucide="pause" class="h-3 w-3"></i>
    </button>
</div>

<main id="main" class="flex-1 max-w-7xl w-full mx-auto px-3.5 sm:px-6 py-6 sm:py-8">

    <h1 class="sr-only"><?= e($storeName) ?> - Katalog Produk Digital</h1>

    <?php if ($q === '' && $activeCat === ''): ?>
    <div class="max-w-4xl mx-auto mb-8">
        <div class="sticker p-2">
            <?php $bannerIsCustom = banner_is_custom(); ?>
            <?php if ($bannerIsCustom): ?>
                <img src="<?= e(banner_url()) ?>" alt="Banner <?= e($storeName) ?>"
                     class="w-full h-auto block rounded-2xl" fetchpriority="high" decoding="async">
            <?php else: ?>
                <picture>
                    <source srcset="/assets/img/banner-1200.webp" type="image/webp">
                    <img src="/assets/img/banner-1200.jpg" alt="Banner <?= e($storeName) ?>"
                         width="1200" height="673" fetchpriority="high" decoding="async"
                         class="w-full h-auto block rounded-2xl">
                </picture>
            <?php endif; ?>
            <div class="flex flex-wrap gap-2 p-2 pb-1">
                <span class="tag">♡ Official Store</span>
                <a href="<?= e($testiUrl) ?>" target="_blank" rel="noopener noreferrer" class="tag underline">⭐ Lihat Testimoni</a>
                <span class="tag">🛡️ Full Garansi SnK</span>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <section class="mb-5 space-y-2.5 sm:mb-7 sm:space-y-3 scroll-mt-32" aria-label="Filter kategori">
        <?php /* Dua baris navigasi seperti file owner (gambar owner):
             baris atas = 4 kategori utama sebagai filter grup
             (👑 APK Premium = gabungan kategori APK, 🎮 Top Up Game,
              📝 Joki Tugas, 🎀 Hand Made); baris bawah = chip kategori
             APK yang muncul saat APK Premium dipilih. Model katalog
             lama (8 kategori + subkategori) tetap dipertahankan di
             baliknya — grup hanya menerjemahkan klik ke kategori/sub
             asli, jadi tidak ada data yang berubah. */ ?>
        <div class="no-bar relative flex flex-wrap items-center gap-2 pt-1 pb-1" data-nav-groups>
            <a href="/?kategori=ai<?= $q !== '' ? '&q=' . urlencode($q) : '' ?>"
               data-nav-group="apk"
               aria-current="<?= in_array($activeCat, ['ai', 'design', 'streaming', 'study', 'utility'], true) ? 'true' : 'false' ?>"
               class="nav-pill <?= in_array($activeCat, ['ai', 'design', 'streaming', 'study', 'utility'], true) ? 'nav-pill-active' : '' ?>">
                <span aria-hidden="true">👑</span> APK Premium
            </a>
            <?php foreach ([['game', '🎮', 'Top Up Game'], ['joki', '📝', 'Joki Tugas'], ['handmade', '🎀', 'Hand Made']] as [$gid, $gemoji, $gname]):
                $gOpen = $openMap[$gid] ?? false;
                $ghref = '/?kategori=' . $gid . ($q !== '' ? '&q=' . urlencode($q) : '');
                if ($gOpen): ?>
                    <a href="<?= e($ghref) ?>" data-nav-group="<?= e($gid) ?>"
                       aria-current="<?= $activeCat === $gid ? 'true' : 'false' ?>"
                       class="nav-pill <?= $activeCat === $gid ? 'nav-pill-active' : '' ?>">
                        <span aria-hidden="true"><?= $gemoji ?></span> <?= $gname ?>
                    </a>
                <?php else: ?>
                    <span class="nav-pill nav-pill-closed" aria-disabled="true" title="Kategori sedang tutup">
                        <span aria-hidden="true"><?= $gemoji ?></span> <?= $gname ?>
                        <span class="tag">Tutup</span>
                    </span>
                <?php endif;
            endforeach; ?>
        </div>

        <div class="no-bar relative flex items-center gap-2 overflow-x-auto pb-2 <?= in_array($activeCat, ['ai', 'design', 'streaming', 'study', 'utility'], true) ? '' : 'hidden' ?>"
             data-apk-bar aria-label="Kategori APK">
            <a href="/?kategori=ai<?= $q !== '' ? '&q=' . urlencode($q) : '' ?>"
               data-nav-subcat="ai"
               aria-current="<?= $activeCat === 'ai' && $activeSub === '' ? 'true' : 'false' ?>"
               class="nav-pill nav-pill-sm <?= $activeCat === 'ai' && $activeSub === '' ? 'nav-pill-active' : '' ?>">
                <span aria-hidden="true">🌟</span> Semua APK
            </a>
            <?php foreach (['ai', 'streaming', 'design', 'study', 'utility'] as $scid):
                $sc = $catNames[$scid] ?? null;
                if ($sc === null) continue;
                $sOpen = $openMap[$scid] ?? false;
                $sEmoji = '';
                foreach ($cats as $cc) { if ($cc['id'] === $scid) { $sEmoji = (string) $cc['emoji']; break; } }
                $shref = '/?kategori=' . $scid . ($q !== '' ? '&q=' . urlencode($q) : '');
                if ($sOpen): ?>
                    <a href="<?= e($shref) ?>" data-nav-subcat="<?= e($scid) ?>"
                       aria-current="<?= $activeCat === $scid && $activeSub === '' ? 'true' : 'false' ?>"
                       class="nav-pill nav-pill-sm <?= $activeCat === $scid && $activeSub === '' ? 'nav-pill-active' : '' ?>">
                        <?php if ($sEmoji !== ''): ?><span aria-hidden="true"><?= e($sEmoji) ?></span><?php endif; ?>
                        <?= e($sc) ?>
                    </a>
                <?php else: ?>
                    <span class="nav-pill nav-pill-sm nav-pill-closed" aria-disabled="true" title="Kategori sedang tutup">
                        <?php if ($sEmoji !== ''): ?><span aria-hidden="true"><?= e($sEmoji) ?></span><?php endif; ?>
                        <?= e($sc) ?> <span class="tag">Tutup</span>
                    </span>
                <?php endif;
            endforeach; ?>
        </div>

        <div class="no-bar relative flex items-center gap-2 overflow-x-auto pt-1 pb-3">
            <a href="/<?= $q !== '' ? '?q=' . urlencode($q) : '' ?>"
               data-nav-cat=""
               class="nav-pill <?= $activeCat === '' ? 'nav-pill-active' : '' ?>">
                <span aria-hidden="true">🌟</span> Semua
            </a>
            <?php foreach ($cats as $c):
                $isOpen = (int) $c['is_open'] === 1;
                $href = '/?kategori=' . urlencode($c['id']) . ($q !== '' ? '&q=' . urlencode($q) : '');
                ?>
                <?php if ($isOpen): ?>
                    <a href="<?= e($href) ?>"
                       data-nav-cat="<?= e($c['id']) ?>"
                       class="nav-pill <?= $activeCat === $c['id'] ? 'nav-pill-active' : '' ?>">
                        <span aria-hidden="true"><?= e($c['emoji']) ?></span>
                        <?= e($c['name']) ?>
                    </a>
                <?php else: ?>
                    <span class="nav-pill nav-pill-closed" aria-disabled="true" title="Kategori sedang tutup">
                        <span aria-hidden="true"><?= e($c['emoji']) ?></span>
                        <?= e($c['name']) ?>
                        <span class="tag">Tutup</span>
                    </span>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <?php foreach ($allSubcats as $barCat => $barSubs): if (!$barSubs) continue; ?>
            <div class="no-bar relative flex items-center gap-2 overflow-x-auto pb-2 <?= $activeCat === $barCat ? '' : 'hidden' ?>"
                 data-sub-bar="<?= e($barCat) ?>"
                 aria-label="Subkategori <?= e($catNames[$barCat] ?? $barCat) ?>">
                <a href="/?kategori=<?= urlencode($barCat) ?><?= $q !== '' ? '&q=' . urlencode($q) : '' ?>"
                   data-nav-parent="<?= e($barCat) ?>" data-nav-sub=""
                   class="nav-pill <?= $activeCat === $barCat && $activeSub === '' ? 'nav-pill-active' : '' ?>">
                    🌟 Semua
                </a>
                <?php foreach ($barSubs as $s): ?>
                    <a href="/?kategori=<?= urlencode($barCat) ?>&sub=<?= urlencode($s['id']) ?><?= $q !== '' ? '&q=' . urlencode($q) : '' ?>"
                       data-nav-parent="<?= e($barCat) ?>" data-nav-sub="<?= e($s['id']) ?>"
                       class="nav-pill <?= $activeCat === $barCat && $activeSub === $s['id'] ? 'nav-pill-active' : '' ?>">
                        <?php if ($s['emoji'] !== ''): ?><span aria-hidden="true"><?= e($s['emoji']) ?></span><?php endif; ?>
                        <?= e($s['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>

        <p id="catalog-count" aria-live="polite" class="muted text-xs font-semibold <?= (($q !== '' || $activeCat !== '') && !($catClosed ?? false)) ? '' : 'hidden' ?>">
            <?= (int) $matchedCount ?> layanan ditemukan<?= $q !== '' ? ' untuk “' . e($q) . '”' : '' ?>.
            <a href="/" class="ml-1 font-bold accent underline">Reset</a>
        </p>
    </section>

    <?php if ($activeCat === 'joki'): ?>
    <div class="sticker p-4 mb-6 mt-1" data-joki-note>
        <h4 class="font-semibold mb-1">📌 Ketentuan Joki Tugas</h4>
        <p class="muted text-sm leading-relaxed">Biaya pengerjaan tugas <strong>fleksibel menyesuaikan tingkat kesulitan materi, jumlah halaman/slide, serta batas waktu (deadline)</strong>. Silakan klik tombol <strong>Konsultasi &amp; Order via WA</strong> pada layanan yang kamu butuhkan untuk kesepakatan harga bersama admin.</p>
    </div>
    <?php endif; ?>

    <?php if ($catClosed ?? false): ?>
        <div class="sticker text-center py-14 px-4">
            <p class="text-4xl mb-2">🔒</p>
            <h2 class="font-semibold text-lg">Kategori ini sedang ditutup</h2>
            <p class="muted text-sm mb-4"><?= e(setting('store_closed_msg', 'Layanan ini sedang tutup. Silakan cek kategori lain atau hubungi admin.')) ?></p>
            <div class="flex flex-wrap justify-center gap-2">
                <a href="/" class="btn btn-primary">Lihat kategori lain</a>
                <a href="https://wa.me/<?= e($adminWa) ?>" target="_blank" rel="noopener noreferrer" class="btn">
                    <i data-lucide="message-circle" class="h-4 w-4"></i> Hubungi admin
                </a>
            </div>
        </div>
    <?php elseif (!$products): ?>
        <?php if ($allOpenCount === 0): ?>
            <div class="sticker text-center py-14 px-4">
                <p class="text-4xl mb-2">🥺</p>
                <h2 class="font-semibold text-lg">Toko sedang tutup</h2>
                <p class="muted text-sm mb-4"><?= e(setting('store_closed_msg', 'Layanan ini sedang tutup. Silakan cek kategori lain atau hubungi admin.')) ?></p>
                <a href="https://wa.me/<?= e($adminWa) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary">
                    <i data-lucide="message-circle" class="h-4 w-4"></i> Hubungi admin
                </a>
            </div>
        <?php else: ?>
            <div class="sticker text-center py-14 px-4">
                <p class="text-4xl mb-2">🥺</p>
                <h2 class="font-semibold text-lg">Layanan tidak ditemukan</h2>
                <p class="muted text-sm mb-4">Coba kata kunci lain ya.</p>
                <a href="/" class="btn btn-primary">Lihat semua</a>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div id="catalog-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 pt-2">
            <?php foreach ($products as $p):
                $isOpen = $openMap[$p['category_id']] ?? false;
                $isMatch = isset($matched[(int) $p['id']]);
                $available = array_values(array_filter($p['variants'], 'variant_available'));
                $first = $available[0] ?? $p['variants'][0];
                $buyLabel = $p['category_id'] === 'game' ? 'Top Up ♡' : ($p['category_id'] === 'handmade' ? 'Custom ♡' : 'Beli Sekarang ♡');
                $packLabel = $p['category_id'] === 'game' ? 'Pilih nominal top up' : 'Pilih paket yang kamu mau';
                $priceText = static fn(array $v): string => $v['price_max'] !== null
                    ? rupiah($v['price']) . ' – ' . rupiah($v['price_max']) : rupiah($v['price']);
                $g = game_field_info([['product_id' => (int) $p['id'], 'category_id' => $p['category_id']]]);
                $notePlaceholder = $p['category_id'] === 'joki'
                    ? 'Tulis judul tugas, jumlah halaman & deadline'
                    : ($p['category_id'] === 'handmade'
                        ? 'Keterangan custom ganci/fotostrip atau kirim via WA'
                        : 'Contoh: email invite pribadi / catatan khusus');
                ?>
                <article class="sticker card p-4 flex flex-col<?= $isMatch ? '' : ' hidden' ?>"
                         data-product-card="<?= (int) $p['id'] ?>"
                         data-detail-url="/produk?id=<?= (int) $p['id'] ?>"
                         data-product-name="<?= e($p['name']) ?>"
                         data-product-variant="<?= e($first['label']) ?>"
                         data-product-price="<?= e($priceText($first)) ?>"
                         data-product-category="<?= e($p['category_id']) ?>"
                         data-product-subcategory="<?= e((string) ($p['subcategory_id'] ?? '')) ?>"
                         data-search="<?= e(mb_strtolower($p['name'] . ' ' . $p['subtext'] . ' ' . $p['description'] . ' ' . $p['category_name'])) ?>"
                         data-product-joki="<?= $p['is_quote'] ? '1' : '0' ?>"
                         data-game-label="<?= e($g['label']) ?>"
                         data-game-placeholder="<?= e($g['placeholder']) ?>"
                         data-note-placeholder="<?= e($notePlaceholder) ?>">
                    <span class="tape" aria-hidden="true"></span>

                    <div class="flex items-center justify-between gap-2 mb-3 mt-1">
                        <span class="muted text-xs font-bold truncate"><?= e($p['category_name']) ?></span>
                        <?php if (!$isOpen): ?>
                            <span class="tag">Tutup</span>
                        <?php elseif ($p['badge'] !== ''): ?>
                            <span class="tag"><?= e($p['badge']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="flex items-center gap-3 mb-3">
                        <div class="tile w-12 h-12 shrink-0 grid place-items-center text-sm tile-<?= e($p['category_id']) ?>"
                             aria-hidden="true"><?= e($p['icon']) ?></div>
                        <div class="min-w-0">
                            <h2 class="font-semibold leading-tight">
                                <a href="/produk?id=<?= (int) $p['id'] ?>" class="hover:underline"
                                   aria-label="Lihat detail <?= e($p['name']) ?>"><?= e($p['name']) ?></a>
                            </h2>
                            <p class="accent text-xs font-bold mt-0.5"><?= e($p['subtext']) ?></p>
                        </div>
                    </div>

                    <?php if ($p['features']): ?>
                        <ul class="space-y-1 mb-4 text-xs muted font-semibold">
                            <?php foreach (array_slice($p['features'], 0, 3) as $feat): ?>
                                <li class="flex gap-2">
                                    <span class="accent" aria-hidden="true">♡</span>
                                    <span class="line-clamp-1"><?= e($feat) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <div class="mt-auto">
                        <?php if ($p['is_quote']): ?>
                            <div class="ticket mb-3 justify-between text-xs font-bold" style="cursor:default">
                                <span class="muted">Biaya pengerjaan</span><span>Sesuai kesepakatan</span>
                            </div>
                            <a href="https://wa.me/<?= e($adminWa) ?>?text=<?= rawurlencode('Halo Admin Bbylaa Store, saya mau konsultasi tugas: ' . $p['name']) ?>"
                               target="_blank" rel="noopener noreferrer"
                               class="btn btn-primary w-full">💬 Konsultasi &amp; Order via WA</a>
                        <?php elseif (!$available): ?>
                            <p class="ticket justify-center text-xs font-bold" style="cursor:default">Stok habis</p>
                        <?php else: ?>
                            <?php /* Tombol tiket pembuka sheet pemilih paket (desain owner).
                                 Select asli tetap dirender di dalam sheet — tanpa JS
                                 pengunjung memilih paket lewat select itu langsung. */ ?>
                            <button type="button" class="ticket mb-3"
                                    data-pack-open="<?= (int) $p['id'] ?>"
                                    aria-haspopup="dialog"
                                    aria-label="Pilih paket <?= e($p['name']) ?>"
                                    <?= $isOpen ? '' : 'disabled' ?>>
                                <span class="flex-1 min-w-0">
                                    <span class="muted block text-[11px] font-bold leading-snug" data-pack-label><?= e($first['label']) ?></span>
                                    <span class="font-cute font-bold text-lg accent" data-price-display><?= e($priceText($first)) ?></span>
                                </span>
                                <span class="tag shrink-0" style="background: var(--surface)"><?= count($available) > 1 ? count($available) . ' paket ▾' : 'Detail ▾' ?></span>
                            </button>

                            <div class="flex gap-2">
                                <form action="/keranjang/tambah" method="post" data-buy-form>
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="variant_id" value="<?= (int) $first['id'] ?>" data-card-variant>
                                    <input type="hidden" name="qty" value="1">
                                    <button type="submit" class="btn btn-icon"
                                            <?= $isOpen ? '' : 'disabled' ?>
                                            aria-label="Tambah <?= e($p['name']) ?> ke keranjang">🛒</button>
                                </form>
                                <form action="/keranjang/tambah" method="post" data-buy-now class="flex-1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="variant_id" value="<?= (int) $first['id'] ?>" data-card-variant>
                                    <input type="hidden" name="qty" value="1">
                                    <input type="hidden" name="direct" value="1">
                                    <button type="submit" class="btn btn-primary w-full"
                                            <?= $isOpen ? '' : 'disabled' ?>
                                            aria-label="<?= e($buyLabel) ?> <?= e($p['name']) ?>"><?= e($buyLabel) ?></button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <div id="empty-filter" class="sticker <?= (int) $matchedCount === 0 ? '' : 'hidden' ?> text-center py-14 px-4">
            <p class="text-4xl mb-2">🥺</p>
            <h2 class="font-semibold text-lg">Layanan tidak ditemukan</h2>
            <p class="muted text-sm mb-4">Coba kata kunci lain ya.</p>
            <a href="/" class="btn btn-primary">Lihat semua</a>
        </div>
    <?php endif; ?>

    <section class="mt-14" aria-label="Keunggulan">
        <h2 class="text-2xl font-bold text-center">Kenapa belanja di <?= e($storeName) ?>? 🎀</h2>
        <p class="muted text-sm text-center mt-1 mb-6">Layanan ramah, respon kilat, terbukti amanah dan terpercaya.</p>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="sticker p-5">
                <p class="text-3xl mb-2" aria-hidden="true">⭐</p>
                <h3 class="font-semibold">3.000+ Testimoni Puas</h3>
                <p class="muted text-xs leading-relaxed mt-1">Bukti kepuasan ribuan pelanggan dapat dicek langsung di saluran Telegram kami.</p>
            </div>
            <div class="sticker p-5">
                <p class="text-3xl mb-2" aria-hidden="true">🔁</p>
                <h3 class="font-semibold">Full Garansi SnK</h3>
                <p class="muted text-xs leading-relaxed mt-1">Garansi replace ganti baru untuk akun aplikasi, dan revisi sampai tuntas untuk tugas.</p>
            </div>
            <div class="sticker p-5">
                <p class="text-3xl mb-2" aria-hidden="true">⚡</p>
                <h3 class="font-semibold">Proses Cepat &amp; Legal</h3>
                <p class="muted text-xs leading-relaxed mt-1">Top up game via ID resmi tanpa sandi, produk handmade rapi &amp; aesthetic.</p>
            </div>
        </div>
    </section>
</main>

<?php if ($activeCat === '' && $q === ''):
    // Data terstruktur untuk mesin pencari (hanya halaman utama katalog).
    $ldStore = [
        '@context' => 'https://schema.org',
        '@type' => 'Store',
        'name' => $storeName,
        'url' => base_url() . '/',
        'image' => base_url() . (banner_url() ?? '/assets/img/banner-1200.jpg'),
        'telephone' => '+' . preg_replace('/\D+/', '', $adminWa),
        'priceRange' => 'Rp',
        'currenciesAccepted' => 'IDR',
        'paymentAccepted' => (string) setting('payments', 'QRIS, DANA / E-Wallet, Transfer Bank'),
    ];
    ?>
    <script type="application/ld+json"><?= json_encode($ldStore, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endif; ?>

<?php require BBY_APP . '/views/partials/cart-drawer.php'; ?>

<template id="joki-note-template">
    <div class="sticker p-4 mb-6 mt-1">
        <h4 class="font-semibold mb-1">📌 Ketentuan Joki Tugas</h4>
        <p class="muted text-sm leading-relaxed">Biaya pengerjaan tugas <strong>fleksibel menyesuaikan tingkat kesulitan materi, jumlah halaman/slide, serta batas waktu (deadline)</strong>. Silakan klik tombol <strong>Konsultasi &amp; Order via WA</strong> pada layanan yang kamu butuhkan untuk kesepakatan harga bersama admin.</p>
    </div>
</template>

<?php
// Sheet pemilih paket: satu panel per produk yang bisa dibeli (punya varian tersedia).
// Dirender server supaya tanpa JS pun paket tetap bisa dipilih lewat select aslinya.
$packageSheets = [];
foreach ($products as $p) {
    if ($p['is_quote']) {
        continue;
    }
    $available = array_values(array_filter($p['variants'], 'variant_available'));
    if (!$available) {
        continue;
    }
    $first = $available[0];
    $vars = [];
    foreach ($p['variants'] as $v) {
        $vars[] = [
            'id'        => (int) $v['id'],
            'label'     => $v['label'],
            'price'     => $v['price'],
            'price_max' => $v['price_max'],
            'available' => variant_available($v),
            'selected'  => (int) $v['id'] === (int) $first['id'],
        ];
    }
    $packageSheets[(int) $p['id']] = [
        'name'        => $p['name'],
        'icon'        => $p['icon'],
        'category_id' => $p['category_id'],
        'packLabel'   => $p['category_id'] === 'game' ? 'Pilih nominal top up' : 'Pilih paket yang kamu mau',
        'variants'    => $vars,
    ];
}
require BBY_APP . '/views/partials/package-sheet.php';
?>
