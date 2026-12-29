<?php
/**
 * Halaman detail produk.
 *
 * @var array $product, $cat, $cart
 * @var bool $isOpen
 */
declare(strict_types=1);

$adminWa = setting('admin_whatsapp', '6282318613826');
$storeName = setting('store_name', 'Bbylaa Store');

// Varian default = varian pertama yang tersedia (jika ada), agar harga awal
// yang dirender server sama dengan yang dipilih browser.
$available = array_values(array_filter($product['variants'], 'variant_available'));
$defaultVariant = $available[0] ?? ($product['variants'][0] ?? null);
$defaultVariantId = $defaultVariant['id'] ?? 0;
$defaultPrice = $defaultVariant
    ? ($defaultVariant['price_max'] !== null
        ? rupiah($defaultVariant['price']) . ' – ' . rupiah($defaultVariant['price_max'])
        : rupiah($defaultVariant['price']))
    : '—';
$hasRange = false;
foreach ($product['variants'] as $v) {
    if ($v['price_max'] !== null) {
        $hasRange = true;
    }
}
?>


<header class="sticky top-0 z-40" style="background: var(--surface); border-bottom: 2px solid var(--line)">
    <div class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-3.5 py-3 sm:px-6">
        <a href="/" class="btn">
            <i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke katalog
        </a>
        <div class="flex items-center gap-2">
            <button type="button" class="btn btn-icon" data-theme-toggle aria-label="Ganti tema" title="Ganti tema">
                <span data-theme-icon aria-hidden="true">🌙</span>
            </button>
            <button type="button" data-cart-open aria-label="Buka keranjang belanja" class="btn relative">
                <i data-lucide="shopping-cart" class="h-4 w-4"></i>
                <span class="hidden sm:inline">Keranjang</span>
                <span data-cart-badge class="<?= ($cart['count'] ?? 0) > 0 ? '' : 'hidden' ?> tag absolute -top-2 -right-2"
                      style="background: var(--btn); color: var(--btn-ink)"><?= (int) ($cart['count'] ?? 0) ?></span>
            </button>
        </div>
    </div>
</header>

<main id="main" class="mx-auto w-full max-w-5xl flex-1 px-3.5 py-6 sm:px-6 sm:py-10">

    <nav aria-label="Breadcrumb" class="muted mb-4 flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
        <a href="/" class="hover:underline">Beranda</a>
        <span aria-hidden="true">/</span>
        <a href="/?kategori=<?= e($product['category_id']) ?>" class="hover:underline"><?= e($product['category_name']) ?></a>
        <span aria-hidden="true">/</span>
        <span style="color: var(--ink)"><?= e($product['name']) ?></span>
    </nav>

    <?php if (!$isOpen): ?>
        <div class="sticker mb-4 flex items-start gap-2.5 p-3.5 text-xs font-semibold">
            <i data-lucide="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0"></i>
            <span><?= e(setting('store_closed_msg', 'Kategori ini sedang ditutup oleh admin. Kamu masih bisa melihat detail, tetapi pemesanan belum dibuka.')) ?></span>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-5">

        <div class="lg:col-span-3">
            <div class="sticker overflow-hidden">
                <?php if ($product['images']): ?>
                    <div class="no-bar relative flex snap-x snap-mandatory overflow-x-auto" tabindex="0" role="group" aria-label="Galeri contoh produk">
                        <?php foreach ($product['images'] as $img): ?>
                            <img src="/assets/img/<?= e($img) ?>" alt="Contoh <?= e($product['name']) ?>"
                                 loading="lazy" width="800" height="450"
                                 class="h-56 w-full shrink-0 snap-center object-cover sm:h-80">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="p-5 sm:p-6">
                    <div class="mb-3 flex flex-wrap items-center gap-2">
                        <span class="tag"><?= e($product['category_name']) ?></span>
                        <?php if ($product['badge'] !== ''): ?>
                            <span class="tag"><?= e($product['badge']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="tile w-14 h-14 shrink-0 grid place-items-center text-base tile-<?= e($product['category_id']) ?>"
                             aria-hidden="true"><?= e($product['icon']) ?></div>
                        <div class="min-w-0">
                            <h1 class="text-lg font-bold leading-tight sm:text-2xl"><?= e($product['name']) ?></h1>
                            <p class="accent mt-1 text-xs font-bold sm:text-sm"><?= e($product['subtext']) ?></p>
                        </div>
                    </div>

                    <p class="mt-4 text-sm leading-relaxed muted"><?= e($product['description']) ?></p>

                    <?php if ($product['features']): ?>
                        <h2 class="mt-5 mb-2 text-xs font-bold uppercase tracking-wider">Yang kamu dapat</h2>
                        <ul class="grid grid-cols-1 gap-1.5 text-xs sm:grid-cols-2">
                            <?php foreach ($product['features'] as $feat): ?>
                                <li class="muted flex items-start gap-1.5 font-semibold">
                                    <span class="accent" aria-hidden="true">♡</span>
                                    <span><?= e($feat) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="lg:col-span-2">
            <div class="sticker sticky top-4 p-5 sm:p-6">
                <?php if ($product['is_quote']): ?>
                    <span class="muted block text-[11px] font-bold">Biaya pengerjaan</span>
                    <p class="accent mt-1 text-lg font-bold">Menyesuaikan kesulitan &amp; deadline</p>
                    <p class="muted mt-2 text-xs leading-relaxed">
                        Harga final disepakati bersama admin via WhatsApp sebelum pengerjaan dimulai.
                    </p>
                    <a href="https://wa.me/<?= e($adminWa) ?>?text=<?= rawurlencode('Halo Admin Bbylaa Store, saya mau konsultasi layanan: ' . $product['name']) ?>"
                       target="_blank" rel="noopener noreferrer"
                       class="btn btn-primary mt-4 w-full">
                        <i data-lucide="message-circle" class="h-4 w-4"></i> Konsultasi via WhatsApp
                    </a>
                <?php else: ?>
                    <form id="buy-form" action="/keranjang/tambah" method="post" class="space-y-3">
                        <?= csrf_field() ?>
                        <div>
                            <label for="variant" class="mb-1.5 block text-xs font-bold">
                                <?= $product['category_id'] === 'game' ? 'Pilih nominal' : 'Pilih paket' ?>
                            </label>
                            <select id="variant" name="variant_id" class="field py-2.5 text-sm" <?= $isOpen ? '' : 'disabled' ?>>
                                <?php foreach ($product['variants'] as $i => $v):
                                    $avail = variant_available($v);
                                    $priceText = $v['price_max'] !== null
                                        ? rupiah($v['price']) . ' – ' . rupiah($v['price_max'])
                                        : rupiah($v['price']);
                                    $stockText = $v['stock'] === null ? '' : ($v['stock'] > 0 ? ' • sisa ' . $v['stock'] : ' • HABIS');
                                    ?>
                                    <option value="<?= (int) $v['id'] ?>" <?= (int) $v['id'] === $defaultVariantId ? 'selected' : '' ?> <?= $avail ? '' : 'disabled' ?>>
                                        <?= e($v['label'] . $stockText) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="ticket">
                            <span class="flex-1 min-w-0">
                                <span class="muted block text-[11px] font-bold">Harga</span>
                                <span class="font-cute font-bold text-xl accent" data-price><?= e($defaultPrice) ?></span>
                            </span>
                            <span class="flex items-center gap-1" style="border: 2px solid var(--line-soft); border-radius: 999px">
                                <button type="button" data-qty-step="-1" class="btn btn-icon !border-0 !shadow-none" aria-label="Kurangi">−</button>
                                <input id="buy-qty" name="qty" type="number" value="1" min="1" max="20" readonly
                                       class="w-10 border-0 bg-transparent text-center text-sm font-bold focus:outline-none"
                                       aria-label="Jumlah" style="color: var(--ink)">
                                <button type="button" data-qty-step="1" class="btn btn-icon !border-0 !shadow-none" aria-label="Tambah">+</button>
                            </span>
                        </div>

                        <button type="submit" class="btn btn-primary w-full" <?= $isOpen ? '' : 'disabled' ?>>
                            <i data-lucide="shopping-cart" class="h-4 w-4"></i>
                            <?= $isOpen ? 'Tambah ke Keranjang' : 'Kategori Tutup' ?>
                        </button>
                        <a href="https://wa.me/<?= e($adminWa) ?>?text=<?= rawurlencode('Halo Admin Bbylaa Store, saya mau tanya produk: ' . $product['name']) ?>"
                           target="_blank" rel="noopener noreferrer" class="btn w-full">
                            <i data-lucide="message-circle" class="h-3.5 w-3.5"></i> Tanya CS dulu
                        </a>
                    </form>
                <?php endif; ?>

                <ul class="muted mt-4 space-y-1.5 pt-3 text-[11px] font-semibold" style="border-top: 2px dashed var(--line-soft)">
                    <li class="flex items-center gap-1.5"><span class="accent" aria-hidden="true">♡</span> Garansi sesuai SnK toko</li>
                    <li class="flex items-center gap-1.5"><span class="accent" aria-hidden="true">♡</span> Proses cepat setelah pembayaran</li>
                    <li class="flex items-center gap-1.5"><span class="accent" aria-hidden="true">♡</span> Pesanan tercatat &amp; bisa dilacak</li>
                </ul>
            </div>
        </div>
    </div>

    <?php if (!$product['is_quote'] && count($product['variants']) > 1): ?>
        <section class="sticker mt-6 p-5 sm:p-6">
            <h2 class="mb-3 text-sm font-bold">Daftar harga</h2>
            <div class="relative overflow-x-auto" tabindex="0" role="region" aria-label="Daftar harga">
                <table class="w-full min-w-[420px] text-left text-xs">
                    <thead>
                        <tr style="border-bottom: 2px solid var(--line-soft)">
                            <th class="table-head py-2 pr-3">Paket</th>
                            <th class="table-head py-2 pr-3">Harga</th>
                            <th class="table-head py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($product['variants'] as $v): ?>
                            <tr style="border-bottom: 1px solid var(--line-soft)">
                                <td class="py-2 pr-3 font-semibold"><?= e($v['label']) ?></td>
                                <td class="py-2 pr-3 font-bold accent">
                                    <?= $v['price_max'] !== null ? rupiah($v['price']) . ' – ' . rupiah($v['price_max']) : rupiah($v['price']) ?>
                                </td>
                                <td class="py-2">
                                    <?php if (variant_available($v)): ?>
                                        <span class="tag">Tersedia</span>
                                    <?php else: ?>
                                        <span class="tag">Habis</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php
// Data terstruktur: Product + Offer + BreadcrumbList.
$ldFirst = $product['variants'][0] ?? null;
foreach ($product['variants'] as $v) {
    if (variant_available($v) && ($ldFirst === null || !variant_available($ldFirst))) {
        $ldFirst = $v;
    }
}
$ldFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP;
$ldProduct = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $product['name'],
    'description' => mb_substr($product['description'], 0, 300),
    'sku' => (string) $product['id'],
    'category' => $product['category_name'],
    'url' => base_url() . '/produk?id=' . (int) $product['id'],
];
if ($product['images']) {
    $ldProduct['image'] = base_url() . '/assets/img/' . $product['images'][0];
}
if ($ldFirst && !(int) $product['is_quote']) {
    $ldProduct['offers'] = [
        '@type' => 'Offer',
        'priceCurrency' => 'IDR',
        'price' => (int) $ldFirst['price'],
        'availability' => variant_available($ldFirst) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        'url' => base_url() . '/produk?id=' . (int) $product['id'],
    ];
}
$ldCrumbs = [
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => base_url() . '/'],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $product['category_name'], 'item' => base_url() . '/?kategori=' . $product['category_id']],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $product['name']],
    ],
];
?>
<script type="application/ld+json"><?= json_encode($ldProduct, $ldFlags) ?></script>
<script type="application/ld+json"><?= json_encode($ldCrumbs, $ldFlags) ?></script>

<?php require BBY_APP . '/views/partials/cart-drawer.php'; ?>

<script>
(function () {
    var form = document.getElementById('buy-form');
    if (!form) return;
    var select = document.getElementById('variant');
    var priceEl = form.querySelector('[data-price]');
    var qtyEl = document.getElementById('buy-qty');

    var prices = <?= json_encode(array_map(static fn(array $v): array => [
        'id' => (int) $v['id'], 'price' => (int) $v['price'], 'max' => $v['price_max'],
    ], $product['variants']), JSON_UNESCAPED_UNICODE) ?>;

    function fmt(n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); }

    function paint() {
        var cur = prices.filter(function (p) { return String(p.id) === select.value; })[0];
        if (!cur) return;
        priceEl.textContent = cur.max !== null ? (fmt(cur.price) + ' – ' + fmt(cur.max)) : fmt(cur.price);
    }
    select.addEventListener('change', paint);
    paint();

    form.querySelectorAll('[data-qty-step]').forEach(function (b) {
        b.addEventListener('click', function () {
            var next = Math.max(1, Math.min(20, (parseInt(qtyEl.value, 10) || 1) + parseInt(b.dataset.qtyStep, 10)));
            qtyEl.value = next;
        });
    });

    form.addEventListener('submit', function (ev) {
        if (!window.addToCart) return; // tanpa JS: biarkan form POST ke /keranjang/tambah
        ev.preventDefault();
        window.addToCart(select.value, <?= json_encode($product['name'], JSON_UNESCAPED_UNICODE) ?>, qtyEl.value);
    });
})();
</script>
