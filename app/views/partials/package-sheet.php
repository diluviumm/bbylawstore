<?php
/**
 * Sheet pemilih paket (desain owner): daftar varian sebagai tombol .
 * JS menyembunyikan select asli di dalamnya — tanpa JS, select itu
 * tetap tampil sebagai fallback dan pilihan diteruskan lewat
 * data-card-variant oleh JS lama (initVariants).
 *
 * @var array  $packageSheets  peta id produk => ['name','icon','category_id','packLabel','variants'=>[['id','label','price','price_max','available']]]
 */
declare(strict_types=1);
?>
<div id="package-sheet" class="fixed inset-0 z-[66] hidden overflow-y-auto" role="dialog"
     aria-modal="true" aria-labelledby="ps-title" aria-hidden="true">
    <a href="#" class="overlay" data-ps-close aria-hidden="true" tabindex="-1"></a>
    <div class="relative flex min-h-full items-end justify-center p-0 sm:items-center sm:p-4">
        <div class="sticker relative flex max-h-[92vh] w-full max-w-md flex-col overflow-hidden p-0">
            <div class="flex items-center gap-3 p-4" style="border-bottom: 2px dashed var(--line-soft)">
                <div class="tile flex h-11 w-11 shrink-0 items-center justify-center text-sm" data-ps-tile aria-hidden="true"></div>
                <div class="min-w-0 flex-1">
                    <h2 id="ps-title" class="font-semibold leading-tight" data-ps-name>—</h2>
                    <p class="muted text-xs font-bold" data-ps-pack>Pilih paket yang kamu mau</p>
                </div>
                <button type="button" data-ps-close class="close shrink-0" aria-label="Tutup pemilih paket">×</button>
            </div>
            <?php foreach ($packageSheets as $pid => $sheet): ?>
                <div class="hidden overflow-y-auto p-4" data-ps-panel="<?= (int) $pid ?>">
                    <div class="space-y-2.5" role="radiogroup" aria-label="Pilih paket <?= e($sheet['name']) ?>">
                        <?php foreach ($sheet['variants'] as $v): ?>
                            <button type="button" class="plan" role="radio"
                                    aria-checked="<?= $v['selected'] ? 'true' : 'false' ?>"
                                    data-ps-variant="<?= (int) $v['id'] ?>"
                                    data-ps-label="<?= e($v['label']) ?>"
                                    data-ps-price="<?= e(rupiah($v['price']) . ($v['price_max'] !== null ? ' – ' . rupiah($v['price_max']) : '')) ?>"
                                    <?= $v['available'] ? '' : 'disabled' ?>>
                                <span class="dot" aria-hidden="true"><?= $v['selected'] ? '♡' : '' ?></span>
                                <span class="flex-1 text-sm font-bold leading-snug"><?= e($v['label']) ?></span>
                                <span class="font-cute font-bold accent whitespace-nowrap"><?= e(rupiah($v['price']) . ($v['price_max'] !== null ? ' – ' . rupiah($v['price_max']) : '')) ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <label for="pack-variant-<?= (int) $pid ?>" class="muted mt-4 mb-1 block text-[11px] font-bold">
                        <?= e($sheet['packLabel']) ?> (tanpa JavaScript)
                    </label>
                    <select id="pack-variant-<?= (int) $pid ?>" data-variant-select
                            data-pack-select="<?= (int) $pid ?>"
                            class="field py-2 text-xs"
                            aria-label="Pilih paket <?= e($sheet['name']) ?>">
                        <?php foreach ($sheet['variants'] as $v): ?>
                            <option value="<?= (int) $v['id'] ?>"
                                    data-price="<?= (int) $v['price'] ?>"
                                    data-price-max="<?= $v['price_max'] === null ? '' : (int) $v['price_max'] ?>"
                                <?= $v['available'] ? '' : 'disabled' ?>
                                <?= $v['selected'] ? 'selected' : '' ?>>
                                <?= e($v['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
