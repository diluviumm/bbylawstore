<?php
/**
 * Layout publik. $content diisi oleh layout().
 *
 * Tampilan: tema pastel owner (default terang, tombol 🌙 tukar ke gelap;
 * preferensi disimpan di localStorage 'bbylaa_theme'). Latar halaman diatur
 * admin lewat /admin/background dan disimpan di riwayat.
 */

declare(strict_types=1);

$storeName = setting('store_name', 'Bbylaa Store');
$title = $title ?? $storeName;
// Halaman katalog utama mengirim $titleFull (judul utuh mengikuti file
// owner); halaman lain memakai pola "{title} — {store_name}".
$fullTitle = $titleFull ?? ($title . ' — ' . $storeName);
$desc  = $desc ?? 'Bbylaa Store — APK premium, joki tugas, top up game, dan produk handmade. Proses cepat, full garansi.';
$theme = 'light';
$canonical = $canonical ?? (base_url() . ($_SERVER['REQUEST_URI'] ?? '/'));
$robots = $robots ?? null;
$ogImage = $ogImage ?? (base_url() . (banner_url() ?? '/assets/img/banner-1200.jpg'));
$adminWhatsapp = setting('admin_whatsapp', '6282318613826');
$testiUrl = setting('testi_url', 'https://t.me/testinabilastore');
$waChannel = setting('wa_channel_url', 'https://whatsapp.com/channel/0029VbCfTrxI7BeNl8xXBw1f');
$flashes = take_flashes();
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= e($fullTitle) ?></title>
    <meta name="description" content="<?= e($desc) ?>">
    <link rel="canonical" href="<?= e($canonical) ?>">
    <?php if ($robots): ?><meta name="robots" content="<?= e($robots) ?>"><?php endif; ?>
    <meta name="theme-color" content="#fff5f7" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#1f1424" media="(prefers-color-scheme: dark)">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">

    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($fullTitle) ?>">
    <meta property="og:description" content="<?= e($desc) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <meta name="twitter:card" content="summary_large_image">

    <script>
        // Pasang tema sebelum halaman tampil supaya tidak berkedip.
        (function () {
            var t;
            try { t = localStorage.getItem('bbylaa_theme'); } catch (e) {}
            if (!t) t = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            document.documentElement.dataset.theme = t;
            document.documentElement.classList.toggle('dark', t === 'dark');
        })();
    </script>

    <link rel="icon" type="image/jpeg" href="/assets/img/logo-192.jpg">
    <link rel="stylesheet" href="/assets/css/app.css?v=<?= BBY_VERSION ?>">
    <script src="/assets/vendor/lucide.min.js" defer></script>
</head>
<body class="store-bg min-h-screen flex flex-col antialiased pb-24 sm:pb-0"
      style="--bby-bg-url: url('<?= e(background_url()) ?>'); background-image: <?= e(background_css()) ?>;">

<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-[100]
                       focus:rounded-xl focus:bg-pink-600 focus:px-4 focus:py-2 focus:text-white focus:font-bold">
    Lompat ke konten
</a>

<?php if ($flashes): ?>
    <div class="fixed inset-x-3 top-3 z-[80] flex flex-col items-center gap-2 pointer-events-none sm:inset-x-auto sm:right-4 sm:items-end">
        <?php foreach ($flashes as $f):
            $isErr = ($f['type'] ?? '') === 'error'; ?>
            <div role="<?= $isErr ? 'alert' : 'status' ?>"
                 class="sticker pointer-events-auto w-full max-w-md px-4 py-3 text-sm font-semibold <?= $isErr ? 'accent' : '' ?>">
                <?= e((string) ($f['message'] ?? '')) ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?= $content ?>
<?php require BBY_APP . '/views/partials/checkout-modal.php'; ?>
<?php require BBY_APP . '/views/partials/product-modal.php'; ?>
<!-- Sheet pemilih paket dimuat oleh view katalog (store.php) setelah drawer keranjang. -->

<footer class="mt-auto py-8" style="background: var(--surface); border-top: 2px solid var(--line)">
    <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-4">
        <p class="muted text-xs font-bold">
            <span class="font-cute text-sm" style="color: var(--ink)"><?= e($storeName) ?></span>
            &copy; <?= date('Y') ?> ♡ All rights reserved.
        </p>
        <nav class="flex flex-wrap items-center justify-center gap-3" aria-label="Tautan footer">
            <a href="/privasi" class="btn">🛡️ Privasi</a>
            <a href="/lacak" class="btn">📦 Lacak Pesanan</a>
            <a href="<?= e($testiUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn">⭐ Testimoni</a>
            <a href="<?= e($waChannel) ?>" target="_blank" rel="noopener noreferrer" class="btn">🔔 Saluran WA</a>
            <a href="https://wa.me/<?= e($adminWhatsapp) ?>" target="_blank" rel="noopener noreferrer"
               class="btn btn-primary">💬 Contact CS</a>
        </nav>
    </div>
</footer>

<!-- Navigasi bawah (HP) -->
<nav class="sm:hidden fixed bottom-0 inset-x-0 z-40 grid grid-cols-5 text-center text-[10px] font-extrabold pt-1.5 pb-2"
     style="background: var(--surface); border-top: 2px solid var(--line)" aria-label="Navigasi bawah">
    <a href="/"><span class="block text-lg" aria-hidden="true">🏠</span>Home</a>
    <a href="<?= e($testiUrl) ?>" target="_blank" rel="noopener noreferrer"><span class="block text-lg" aria-hidden="true">⭐</span>Testimoni</a>
    <button type="button" class="relative" data-cart-open aria-label="Buka keranjang belanja">
        <span class="btn btn-primary !w-12 !h-12 !p-0 text-lg -mt-6" aria-hidden="true">🛒</span>
        <span class="block mt-0.5">Keranjang</span>
    </button>
    <a href="<?= e($waChannel) ?>" target="_blank" rel="noopener noreferrer"><span class="block text-lg" aria-hidden="true">🔔</span>Saluran</a>
    <a href="https://wa.me/<?= e($adminWhatsapp) ?>?text=<?= rawurlencode('Halo Admin Bbylaa Store, saya mau tanya / order dong!') ?>"
       target="_blank" rel="noopener noreferrer"><span class="block text-lg" aria-hidden="true">💬</span>Chat CS</a>
</nav>

<div id="toast" role="status" aria-live="polite"
     class="pointer-events-none fixed bottom-24 sm:bottom-8 inset-x-4 mx-auto max-w-sm z-[90] hidden sticker
            px-4 py-3 text-xs font-bold text-center"></div>

<script src="/assets/js/store.js?v=<?= BBY_VERSION ?>" defer></script>
</body>
</html>
