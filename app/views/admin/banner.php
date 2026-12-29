<?php
/**
 * Ganti banner beranda toko.
 *
 * Banner aktif disimpan di setting `home_banner` (nama file di
 * public/assets/img/banners/). Kosongkan = kembali ke banner bawaan.
 */
declare(strict_types=1);

$customUrl = banner_url();
$defaultUrl = '/assets/img/banner-1200.jpg';
?>
<div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
    <div class="card p-4 sm:p-5 xl:col-span-1">
        <h2 class="mb-1 text-sm font-black ink">Ganti banner beranda</h2>
        <p class="mb-3 text-[11px] ink-muted">
            JPG/PNG/WebP, maksimal 5 MB. Disarankan 1200×673 px (rasio 16:9).
            Banner langsung tampil di bagian atas beranda setelah diunggah.
        </p>
        <form action="/admin/banner/upload" method="post" enctype="multipart/form-data" class="space-y-3">
            <?= csrf_field() ?>
            <div>
                <label for="banner_file" class="mb-1 block text-[11px] font-bold ink-muted">File gambar banner</label>
                <input id="banner_file" name="banner_file" type="file" accept="image/jpeg,image/png,image/webp"
                       required class="field py-2 text-xs">
            </div>
            <div>
                <label for="banner_label" class="mb-1 block text-[11px] font-bold ink-muted">Catatan (opsional)</label>
                <input id="banner_label" name="banner_label" type="text" maxlength="80"
                       placeholder="Misal: promo akhir tahun" class="field py-2 text-sm">
            </div>
            <button type="submit" class="btn-primary px-4 py-2 text-xs">
                <i data-lucide="upload" class="h-3.5 w-3.5"></i> Unggah &amp; pakai banner
            </button>
        </form>

        <?php if ($customUrl): ?>
            <form action="/admin/banner/reset" method="post" class="mt-3 border-t border-[#f6dbe6] pt-3 dark:border-[#3d2340]"
                  onsubmit="return confirm('Kembalikan banner beranda ke banner bawaan?')">
                <?= csrf_field() ?>
                <button type="submit" class="btn-quiet px-4 py-2 text-xs">
                    <i data-lucide="rotate-ccw" class="h-3.5 w-3.5"></i> Pakai banner bawaan
                </button>
            </form>
        <?php endif; ?>
    </div>

    <div class="card p-4 sm:p-5 xl:col-span-2">
        <h2 class="mb-1 text-sm font-black ink">Pratinjau banner aktif</h2>
        <p class="mb-3 text-[11px] ink-muted">
            <?= $customUrl ? 'Banner unggahan admin sedang dipakai di beranda.' : 'Saat ini memakai banner bawaan toko.' ?>
        </p>
        <div class="overflow-hidden rounded-2xl border border-[#f6dbe6] dark:border-[#3d2340]">
            <img src="<?= e($customUrl ?? $defaultUrl) ?>" alt="Pratinjau banner beranda"
                 class="block w-full h-auto" loading="lazy">
        </div>
    </div>
</div>
