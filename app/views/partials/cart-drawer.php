<?php
/**
 * Drawer keranjang + formulir checkout.
 *
 * Rendering awal dilakukan server (tanpa framework JS), lalu JS memperbarui
 * daftar dari respons server setiap kali isi keranjang berubah.
 *
 * Catatan penting: jalur ini sengaja vanilla — CSP produksi melarang
 * 'unsafe-eval', dan Alpine.js membutuhkannya untuk mengevaluasi direktif.
 */
declare(strict_types=1);

$cartState = cart_lines();
?>

<noscript>
    <div class="sticker mx-3 mb-3 px-4 py-2.5 text-center text-xs font-semibold">
        JavaScript dimatikan di browser ini. Kamu tetap bisa melihat katalog, tetapi untuk memesan
        silakan hubungi admin lewat WhatsApp.
    </div>
</noscript>

<div id="cart-drawer" class="fixed inset-0 z-50 hidden overflow-y-auto"
     role="dialog" aria-modal="true" aria-labelledby="cart-title" aria-hidden="true">

    <a href="#" class="overlay" data-cart-close aria-hidden="true" tabindex="-1"></a>

    <div class="relative flex min-h-full items-end justify-center p-0 sm:items-center sm:p-4">
        <div class="sticker relative w-full max-w-lg flex flex-col" style="max-height: 92vh">

            <header class="flex items-start justify-between gap-3 p-4 sm:p-5" style="border-bottom: 2px dashed var(--line-soft)">
                <div>
                    <h2 id="cart-title" class="font-cute font-bold text-lg">Keranjang Belanja 🛒</h2>
                    <p class="muted text-xs font-bold"><span data-cart-count><?= (int) $cartState['count'] ?></span> item dipilih</p>
                </div>
                <button type="button" data-cart-close class="close" aria-label="Tutup keranjang">×</button>
            </header>

            <div class="flex-1 overflow-y-auto p-4 sm:p-5" style="min-height: 6rem">
                <div data-cart-empty class="<?= $cartState['lines'] ? 'hidden' : '' ?> py-10 text-center">
                    <p class="text-4xl mb-2" aria-hidden="true">🧺</p>
                    <p class="text-sm font-bold">Keranjang masih kosong</p>
                    <p class="muted mt-0.5 text-xs">Pilih layanan di katalog lalu tekan tombol Beli.</p>
                </div>

                <ul class="space-y-2.5" data-cart-lines>
                    <?php foreach ($cartState['lines'] as $l): ?>
                        <li class="flex items-center justify-between gap-3 rounded-2xl p-3" style="border: 2px solid var(--line-soft)">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-bold"><?= e($l['name']) ?></p>
                                <p class="accent truncate text-[10px] font-bold"><?= e($l['variant_label']) ?> • <?= (int) $l['qty'] ?>x</p>
                                <p class="mt-0.5 text-[11px] font-black"><?= rupiah((int) $l['subtotal']) ?></p>
                            </div>
                            <form action="/keranjang/hapus" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="variant_id" value="<?= (int) $l['variant_id'] ?>">
                                <button type="submit" class="btn btn-icon !w-8 !h-8 !min-h-0 text-xs"
                                        aria-label="Hapus <?= e($l['name']) ?> dari keranjang">×</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <footer class="p-4 sm:p-5" style="border-top: 2px dashed var(--line-soft)">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <div>
                        <span class="muted block text-[11px] font-bold">Total</span>
                        <span class="font-cute font-bold text-lg accent" data-cart-total><?= rupiah((int) $cartState['total']) ?></span>
                    </div>
                    <button type="button" data-cart-checkout class="btn btn-primary"
                            aria-label="Lanjut checkout" <?= $cartState['lines'] ? '' : 'disabled' ?>>
                        Checkout ➜
                    </button>
                </div>
                <p class="muted text-center text-[10px] leading-relaxed">
                    Pembelian diproses lewat pop-up — halaman katalog tetap terbuka.
                </p>
            </footer>
        </div>
    </div>
</div>
