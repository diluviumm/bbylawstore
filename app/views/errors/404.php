<?php
/** @var string $title */
declare(strict_types=1);
?>
<header class="sticky top-0 z-40" style="background: var(--surface); border-bottom: 2px solid var(--line)">
    <div class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-3.5 py-3 sm:px-6">
        <a href="/" class="flex items-center gap-2.5">
            <img src="/assets/img/logo-192.jpg" alt="" width="36" height="36"
                 class="h-9 w-9 rounded-full object-cover" style="border: 2px solid var(--line)">
            <span class="font-cute text-sm font-bold"><?= e(setting('store_name', 'Bbylaa Store')) ?></span>
        </a>
        <a href="/" class="btn"><i data-lucide="home" class="h-3.5 w-3.5"></i> Beranda</a>
    </div>
</header>
<main id="main" class="mx-auto flex w-full max-w-lg flex-1 flex-col items-center justify-center px-4 py-20 text-center">
    <p class="text-5xl mb-3" aria-hidden="true">🧭</p>
    <h1 class="text-2xl font-bold">404 — Halaman tidak ditemukan</h1>
    <p class="muted mt-2 text-sm">Alamat yang kamu buka tidak ada atau sudah dipindahkan.</p>
    <a href="/" class="btn btn-primary mt-5">Buka katalog</a>
</main>
