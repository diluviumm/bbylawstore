<?php
/**
 * Modal checkout pop-up (satu form untuk produk tunggal atau isi keranjang).
 * State diisi JS saat dibuka — tidak ada form lama yang tersisa antar produk.
 */
declare(strict_types=1);

$payments = array_values(array_filter(array_map('trim', explode(',', (string) setting('payments', 'QRIS,DANA / E-Wallet,Transfer Bank')))));
$paymentLabels = ['QRIS' => 'QRIS', 'DANA / E-Wallet' => 'E-Wallet', 'Transfer Bank' => 'Transfer'];
?>
<div id="checkout-modal" class="fixed inset-0 z-[70] hidden overflow-y-auto" role="dialog"
     aria-modal="true" aria-labelledby="cm-title" aria-hidden="true">
    <a href="#" class="overlay" data-cm-close aria-hidden="true" tabindex="-1"></a>
    <div class="relative flex min-h-full items-end justify-center p-0 sm:items-center sm:p-4">
        <div class="sticker relative flex max-h-[94vh] w-full max-w-lg flex-col overflow-hidden p-5 sm:p-6">
            <button type="button" data-cm-close class="close absolute right-3 top-3 z-10" aria-label="Tutup checkout">×</button>

            <div data-cm-main class="overflow-y-auto pr-1">
                <h2 id="cm-title" class="pr-10 font-cute font-bold text-lg">Konfirmasi Pemesanan 🛍️</h2>
                <p class="muted mt-0.5 text-[11px] font-bold">Order otomatis disimpan &amp; terhubung ke WhatsApp Admin.</p>

                <div class="ticket mt-4 flex-col !items-stretch" style="cursor:default">
                    <div class="flex items-start justify-between gap-2">
                        <span data-cm-product class="min-w-0 text-sm font-bold">—</span>
                        <span data-cm-variant class="tag shrink-0">—</span>
                    </div>
                    <div class="mt-2 flex items-center justify-between">
                        <span class="muted text-[11px] font-bold" data-cm-total-label>Total Pembayaran</span>
                        <span class="font-cute font-bold text-lg accent" data-cm-total>Rp 0</span>
                    </div>
                    <ul data-cm-lines class="mt-2 hidden space-y-1 text-[11px]"></ul>
                </div>

                <p data-cm-joki class="muted mt-3 hidden rounded-2xl p-3 text-[11px] leading-relaxed" style="border: 2px dashed var(--line-soft)">
                    <strong>Biaya menyesuaikan:</strong> harga di atas estimasi awal. Harga final disepakati lewat WhatsApp sesuai tingkat kesulitan &amp; deadline.
                </p>

                <form id="checkout-modal-form" class="mt-4 space-y-3 overflow-y-auto pr-1" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="variant_id" value="0" data-cm-variant-id>
                    <input type="hidden" name="qty" value="1" data-cm-qty>

                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <div>
                            <label for="cm-name" class="mb-1 block text-[11px] font-bold">Nama Pemesan <span class="accent" aria-hidden="true">*</span></label>
                            <input id="cm-name" name="name" type="text" required maxlength="80" autocomplete="name"
                                   class="field py-2 text-xs" placeholder="Masukkan nama kamu">
                            <p class="accent mt-1 hidden text-[10px] font-semibold" data-cm-error="name"></p>
                        </div>
                        <div>
                            <label for="cm-phone" class="mb-1 block text-[11px] font-bold">No. WhatsApp <span class="accent" aria-hidden="true">*</span></label>
                            <input id="cm-phone" name="phone" type="tel" required inputmode="tel" autocomplete="tel" maxlength="20"
                                   class="field py-2 text-xs" placeholder="Contoh: 0823xxxxxxxx">
                            <p class="accent mt-1 hidden text-[10px] font-semibold" data-cm-error="phone"></p>
                        </div>
                    </div>

                    <div data-cm-game-field class="hidden rounded-2xl p-3" style="border: 2px dashed var(--line-soft)">
                        <label for="cm-game" data-cm-game-label class="mb-1 block text-[11px] font-bold">ID Game / Username <span class="accent" aria-hidden="true">*</span></label>
                        <input id="cm-game" name="game_id" type="text" maxlength="120" data-cm-game-input
                               class="field py-2 text-xs" placeholder="Contoh: username">
                        <p class="accent mt-1 hidden text-[10px] font-semibold" data-cm-error="game_id"></p>
                    </div>

                    <fieldset>
                        <legend class="mb-1 block text-[11px] font-bold">Pilihan Pembayaran</legend>
                        <div class="grid grid-cols-3 gap-1.5">
                            <?php foreach ($payments as $i => $pay): ?>
                                <label data-pay-label class="btn justify-center px-2 py-2 text-[11px] !rounded-2xl">
                                    <input type="radio" name="payment" value="<?= e($pay) ?>" class="sr-only" <?= $i === 0 ? 'checked' : '' ?>>
                                    <span class="truncate"><?= e($paymentLabels[$pay] ?? $pay) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>

                    <div>
                        <label for="cm-note" class="mb-1 block text-[11px] font-bold">Catatan Tambahan (Opsional)</label>
                        <textarea id="cm-note" name="note" rows="2" maxlength="400" data-cm-note
                                  class="field py-2 text-xs" placeholder="Contoh: email invite pribadi / catatan khusus"></textarea>
                    </div>

                    <p class="hidden rounded-xl px-3 py-2 text-[11px] font-semibold accent" data-cm-error="cart"></p>

                    <button type="submit" class="btn btn-primary w-full">
                        <i data-lucide="send" class="h-4 w-4"></i> <span data-cm-submit-label>Checkout via WhatsApp</span>
                    </button>
                    <p class="muted text-center text-[10px]">Data pesanan tercatat di sistem sebelum pesan WhatsApp dikirim.</p>
                </form>
            </div>

            <div data-cm-success class="hidden py-6 text-center">
                <span class="tile mx-auto mb-3 flex h-14 w-14 items-center justify-center text-xl" style="border-radius: 999px">✓</span>
                <h3 class="font-cute text-lg font-bold">Pesanan tersimpan!</h3>
                <p class="muted mt-1 text-xs">Kode pesanan kamu:</p>
                <p data-cm-code class="mt-2 font-cute text-xl font-bold accent">—</p>
                <div class="mt-5 flex flex-col gap-2">
                    <a data-cm-wa href="#" target="_blank" rel="noopener noreferrer" class="btn btn-primary w-full">
                        <i data-lucide="message-circle" class="h-4 w-4"></i> Lanjut ke WhatsApp
                    </a>
                    <a data-cm-detail href="#" class="btn w-full">Lihat detail pesanan</a>
                    <button type="button" data-cm-close class="btn w-full">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>
