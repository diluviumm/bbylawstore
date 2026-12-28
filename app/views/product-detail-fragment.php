<?php
/** Popup detail produk — versi ringkas dari app/views/product.php. */
declare(strict_types=1);

$adminWa = setting('admin_whatsapp', '6282318613826');
$firstVariant = $product['variants'][0] ?? null;
$priceText = static function (array $v): string {
    return $v['price_max'] !== null
        ? rupiah($v['price']) . ' – ' . rupiah($v['price_max'])
        : rupiah($v['price']);
};
?>
<div class="space-y-4">
    <div class="flex items-start gap-3">
        <div class="tile w-12 h-12 shrink-0 grid place-items-center text-sm tile-<?= e($product['category_id']) ?>"
             aria-hidden="true"><?= e($product['icon']) ?></div>
        <div class="min-w-0">
            <p class="muted text-[10px] font-bold uppercase tracking-wide"><?= e($product['category_name']) ?></p>
            <h3 class="text-base font-bold sm:text-lg"><?= e($product['name']) ?></h3>
            <p class="accent mt-0.5 text-xs font-bold"><?= e($product['subtext']) ?></p>
        </div>
    </div>

    <?php if ($product['description'] !== ''): ?>
        <p class="muted text-xs leading-relaxed"><?= e($product['description']) ?></p>
    <?php endif; ?>

    <?php if ($product['features']): ?>
        <ul class="space-y-1.5 rounded-2xl p-3 text-xs" style="background: var(--soft)">
            <?php foreach ($product['features'] as $feat): ?>
                <li class="flex items-start gap-2">
                    <span class="accent" aria-hidden="true">♡</span>
                    <span><?= e($feat) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($firstVariant): ?>
        <form action="/keranjang/tambah" method="post" data-detail-form class="space-y-3 rounded-2xl p-3"
              style="border: 2px dashed var(--line-soft)">
            <?= csrf_field() ?>
            <div>
                <label for="pd-variant" class="muted mb-1 block text-[11px] font-bold">Pilih paket</label>
                <select id="pd-variant" name="variant_id" class="field py-2 text-xs">
                    <?php foreach ($product['variants'] as $v): ?>
                        <option value="<?= (int) $v['id'] ?>" data-price="<?= e($priceText($v)) ?>" <?= variant_available($v) ? '' : 'disabled' ?>>
                            <?= e($v['label']) ?> — <?= e($priceText($v)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex items-center justify-between gap-2">
                <div>
                    <span class="muted block text-[10px] font-bold uppercase">Harga</span>
                    <span class="font-cute font-bold accent" data-detail-price><?= e($priceText($firstVariant)) ?></span>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i data-lucide="shopping-cart" class="h-3.5 w-3.5"></i> Tambah ke keranjang
                </button>
            </div>
        </form>
    <?php else: ?>
        <a href="https://wa.me/<?= e($adminWa) ?>?text=<?= rawurlencode('Halo, saya mau tanya ' . $product['name']) ?>"
           target="_blank" rel="noopener noreferrer" class="btn btn-primary w-full">
            <i data-lucide="message-circle" class="h-4 w-4"></i> Tanya CS
        </a>
    <?php endif; ?>
</div>
