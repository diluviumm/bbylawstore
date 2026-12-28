<?php
/** Modal detail produk (pop-up, tanpa pindah halaman). */
declare(strict_types=1);
?>
<div id="product-modal" class="fixed inset-0 z-[65] hidden overflow-y-auto" role="dialog"
     aria-modal="true" aria-labelledby="pd-title" aria-hidden="true">
    <a href="#" class="overlay" data-pd-close aria-hidden="true" tabindex="-1"></a>
    <div class="relative flex min-h-full items-end justify-center p-0 sm:items-center sm:p-4">
        <div class="sticker relative max-h-[92vh] w-full max-w-lg overflow-y-auto p-5 sm:p-6">
            <button type="button" data-pd-close class="close absolute right-3 top-3 z-10" aria-label="Tutup detail produk">×</button>
            <h2 id="pd-title" class="sr-only">Detail produk</h2>
            <div data-pd-body class="pr-10">
                <p class="muted text-xs">Memuat detail…</p>
            </div>
        </div>
    </div>
</div>
