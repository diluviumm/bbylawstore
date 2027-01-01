<?php
/**
 * Pengaturan toko + tiga baris navigasi katalog:
 *  - Baris 1 (tab "Baris 1 · Grup"): label & emoji grup atas
 *    (👑 APK Premium dst.) — setting nav_group_<id>_name/_emoji.
 *  - Baris 2 (tab "Baris 2 · Kategori"): kategori + keanggotaan grup
 *    (chip 🌟 Semua APK = anggota grup 'apk').
 *  - Baris 3 (tab "Baris 3 · Subkategori"): subkategori per kategori.
 *
 * Dirancang untuk PEMILIK TOKO (bukan teknisi):
 *  - ID/alamat halaman dibuat otomatis dari nama; field teknis dilipat.
 *  - Urutan diatur dengan tombol posisi ↑ ↓, bukan angka.
 *  - Setiap field punya penjelasan singkat + contoh.
 *
 * @var array $cats, $subcats
 */
declare(strict_types=1);

$settings = [
    ['key' => 'store_name',       'label' => 'Nama toko',            'type' => 'text',   'hint' => 'Tampil di judul halaman.'],
    ['key' => 'store_tagline',    'label' => 'Tagline',              'type' => 'text',   'hint' => 'Satu baris di bawah nama.'],
    ['key' => 'admin_whatsapp',   'label' => 'Nomor WhatsApp admin', 'type' => 'tel',    'hint' => 'Format 628xxx. Dipakai semua tombol chat.'],
    ['key' => 'wa_channel_url',   'label' => 'URL saluran WhatsApp', 'type' => 'url',    'hint' => 'Tautan saluran broadcast.'],
    ['key' => 'testi_url',        'label' => 'URL testimoni',        'type' => 'url',    'hint' => 'Tautan bukti testimoni (Telegram).'],
    ['key' => 'marquee_text',     'label' => 'Teks berjalan',        'type' => 'text',   'hint' => 'Pisahkan bagian dengan karakter ~.'],
    ['key' => 'store_closed_msg', 'label' => 'Pesan saat tutup',     'type' => 'text',   'hint' => 'Ditampilkan saat toko/kategori ditutup.'],
];

/* Label & emoji baris grup atas diatur admin (tab Toko).
   Kosong = bawaan owner. */
foreach (nav_groups() as $ngid => $nginfo) {
    $settings[] = ['key' => 'nav_group_' . $ngid . '_name', 'label' => 'Label grup ' . $ngid, 'type' => 'text', 'hint' => 'Bawaan: ' . $nginfo['name'] . '. Kosongkan = bawaan.'];
    $settings[] = ['key' => 'nav_group_' . $ngid . '_emoji', 'label' => 'Emoji grup ' . $ngid, 'type' => 'text', 'hint' => 'Bawaan: ' . $nginfo['emoji'] . '. Kosongkan = bawaan.'];
}
$settings[] = ['key' => 'nav_apk_members', 'label' => 'Anggota grup APK (override)', 'type' => 'text', 'hint' => 'Daftar id kategori dipisah koma, mis. ai,streaming. Kosongkan = ikut tab Kategori.'];

$tab = (string) ($_GET['tab'] ?? 'toko');
if (!in_array($tab, ['toko', 'grup', 'kategori', 'sub'], true)) {
    $tab = 'toko';
}
$tabs = [
    'toko'     => ['Toko', 'store'],
    'grup'     => ['Baris 1 · Grup', 'layout-grid'],
    'kategori' => ['Baris 2 · Kategori', 'list-ordered'],
    'sub'      => ['Baris 3 · Subkategori', 'layers'],
];
$emojiPicks = ['✨', '🎨', '🎮', '📚', '📝', '🎬', '🛡️', '🤖', '📱', '🎧', '🎁', '🔥', '💎', '⚡'];

/** Tombol sakelar (dipakai kategori & subkategori). */
if (!function_exists('bby_switch')) {
    function bby_switch(bool $isOpen, string $attr, string $id, string $label): void
    {
        ?>
        <button type="button" role="switch" aria-checked="<?= $isOpen ? 'true' : 'false' ?>"
                aria-label="<?= e($label) ?>"
                <?= $attr ?>="<?= e($id) ?>" data-open="<?= $isOpen ? '1' : '0' ?>"
                class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200
                       <?= $isOpen ? 'bg-pink-700' : 'bg-slate-300' ?>">
            <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white dark:bg-[#1a1021] shadow transition duration-200
                         <?= $isOpen ? 'translate-x-5' : 'translate-x-0' ?>"></span>
        </button>
        <?php
    }
}

/** Deretan emoji siap-klik yang mengisi input teks. */
if (!function_exists('bby_emoji_picks')) {
    function bby_emoji_picks(array $emojis, string $targetId): void
    {
        ?>
        <div class="mt-1 flex flex-wrap gap-1">
            <?php foreach ($emojis as $em): ?>
                <button type="button" data-emoji="<?= e($em) ?>" data-emoji-for="<?= e($targetId) ?>"
                        class="flex h-6 min-w-6 items-center justify-center rounded-lg border border-[#f0d3e0] dark:border-[#4a2b50] px-1.5 text-xs hover:bg-pink-50 dark:hover:bg-pink-500/10"
                        aria-label="Pakai emoji <?= e($em) ?>"><?= e($em) ?></button>
            <?php endforeach; ?>
        </div>
        <?php
    }
}
?>
<div class="mb-4 flex flex-wrap gap-1.5" role="tablist" aria-label="Bagian pengaturan">
    <?php foreach ($tabs as $key => [$label, $icon]): ?>
        <a href="/admin/pengaturan?tab=<?= e($key) ?>" role="tab" aria-selected="<?= $tab === $key ? 'true' : 'false' ?>"
           class="chip <?= $tab === $key
               ? 'bg-pink-700 text-white ring-pink-700'
               : 'bg-white dark:bg-[#1a1021] text-[#5c4354] dark:text-[#dcc4d6] ring-[#f0d3e0] dark:ring-[#4a2b50] hover:bg-pink-50 dark:hover:bg-pink-500/10' ?>">
            <i data-lucide="<?= e($icon) ?>" class="h-3 w-3"></i> <?= e($label) ?>
        </a>
    <?php endforeach; ?>
</div>

<?php if ($tab === 'toko'):
    $openCount = 0;
    foreach ($cats as $c) {
        $openCount += (int) $c['is_open'] === 1 ? 1 : 0;
    }
    $anyOpen = $openCount > 0; ?>
    <div class="card mb-4 p-4 sm:p-5">
        <h2 class="mb-1 text-sm font-black text-[#241520] dark:text-[#f7ecf3]">Status toko</h2>
        <p class="mb-2 text-[11px] text-[#6b5563] dark:text-[#c9aec4]">
            Satu tombol untuk membuka atau menutup SELURUH toko sekaligus - tanpa harus mematikan kategori satu per satu.
        </p>
        <p class="mb-3 flex items-center gap-1.5 text-xs font-bold <?= $anyOpen ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300' ?>">
            <span class="h-2 w-2 rounded-full <?= $anyOpen ? 'bg-emerald-500' : 'bg-rose-500' ?>"></span>
            <?= $anyOpen ? 'Toko TAMPIL' : 'Toko TERTUTUP' ?>
            <span class="font-normal text-[#6f5568] dark:text-[#c6a9bf]">(<?= $openCount ?> dari <?= count($cats) ?> kategori terbuka)</span>
        </p>
        <form action="/admin/kategori" method="post"
              onsubmit="return confirm(<?= e(json_encode($anyOpen ? 'Tutup SELURUH toko? Pembeli akan melihat pesan toko tutup.' : 'Buka seluruh toko dan semua kategori?')) ?>)">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $anyOpen ? 'all_close' : 'all_open' ?>">
            <button type="submit" class="<?= $anyOpen ? 'btn-quiet' : 'btn-primary' ?> px-4 py-2 text-xs">
                <i data-lucide="<?= $anyOpen ? 'store' : 'door-open' ?>" class="h-3.5 w-3.5"></i>
                <?= $anyOpen ? 'Tutup seluruh toko' : 'Buka seluruh toko' ?>
            </button>
        </form>
    </div>

    <div class="card p-4 sm:p-5">
        <h2 class="mb-1 text-sm font-black text-[#241520] dark:text-[#f7ecf3]">Informasi toko</h2>
        <p class="mb-3 text-[11px] text-[#6b5563] dark:text-[#c9aec4]">Perubahan langsung berlaku di seluruh halaman.
            Label baris grup atas ada di tab <a href="/admin/pengaturan?tab=grup" class="font-bold accent underline">Baris 1 · Grup</a>.</p>

        <form action="/admin/pengaturan" method="post" class="space-y-2.5">
            <?= csrf_field() ?>
            <?php foreach ($settings as $s): ?>
                <div>
                    <label for="s-<?= e($s['key']) ?>" class="mb-1 block text-[11px] font-bold text-[#6b5563] dark:text-[#c9aec4]"><?= e($s['label']) ?></label>
                    <input id="s-<?= e($s['key']) ?>" name="<?= e($s['key']) ?>" type="<?= e($s['type']) ?>"
                           value="<?= e((string) setting($s['key'], '')) ?>" class="field py-2 text-sm">
                    <p class="mt-0.5 text-[10px] text-[#6f5568] dark:text-[#c6a9bf]"><?= e($s['hint']) ?></p>
                </div>
            <?php endforeach; ?>
            <button type="submit" class="btn-primary mt-1 px-4 py-2 text-xs">
                <i data-lucide="save" class="h-3.5 w-3.5"></i> Simpan pengaturan
            </button>
        </form>
    </div>
<?php endif; ?>

<?php if ($tab === 'grup'): ?>
    <div class="card mb-4 p-4 sm:p-5">
        <h2 class="mb-1 text-sm font-black text-[#241520] dark:text-[#f7ecf3]">Baris 1 · Grup atas</h2>
        <p class="mb-3 text-[11px] text-[#6b5563] dark:text-[#c9aec4]">
            Baris paling atas di toko (👑 APK Premium · 🎮 Top Up Game · 📝 Joki Tugas · 🎀 Hand Made).
            Ganti label/emoji di sini; kosongkan untuk memakai bawaan. Kategori mana yang masuk
            grup diatur di tab <a href="/admin/pengaturan?tab=kategori" class="font-bold accent underline">Baris 2 · Kategori</a>.
        </p>
        <form action="/admin/pengaturan" method="post" class="space-y-2.5">
            <?= csrf_field() ?>
            <?php foreach (nav_groups() as $ngid => $nginfo): ?>
                <div class="flex flex-wrap items-end gap-2 rounded-2xl border border-[#f6dbe6] dark:border-[#3d2340] p-3">
                    <div class="w-20">
                        <label for="g-<?= e($ngid) ?>-emoji" class="mb-1 block text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Emoji <?= e($ngid) ?></label>
                        <input id="g-<?= e($ngid) ?>-emoji" name="nav_group_<?= e($ngid) ?>_emoji" type="text"
                               value="<?= e((string) setting('nav_group_' . $ngid . '_emoji', '')) ?>"
                               placeholder="<?= e($nginfo['emoji']) ?>" class="field py-1.5 text-center text-sm" maxlength="8">
                    </div>
                    <div class="min-w-[9rem] flex-1">
                        <label for="g-<?= e($ngid) ?>-name" class="mb-1 block text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Nama grup <?= e($ngid) ?></label>
                        <input id="g-<?= e($ngid) ?>-name" name="nav_group_<?= e($ngid) ?>_name" type="text"
                               value="<?= e((string) setting('nav_group_' . $ngid . '_name', '')) ?>"
                               placeholder="<?= e($nginfo['name']) ?>" class="field py-1.5 text-sm" maxlength="60">
                        <p class="mt-0.5 text-[10px] text-[#6f5568] dark:text-[#c6a9bf]">Bawaan: <?= e($nginfo['emoji']) ?> <?= e($nginfo['name']) ?> · kosongkan = bawaan</p>
                    </div>
                    <span class="nav-pill" aria-hidden="true"><span><?= e($nginfo['emoji']) ?></span> <?= e($nginfo['name']) ?></span>
                </div>
            <?php endforeach; ?>
            <div>
                <label for="g-apk-members" class="mb-1 block text-[11px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Anggota grup APK (override, opsional)</label>
                <input id="g-apk-members" name="nav_apk_members" type="text"
                       value="<?= e((string) setting('nav_apk_members', '')) ?>"
                       placeholder="ai,streaming,design,study,utility" class="field py-2 text-sm">
                <p class="mt-0.5 text-[10px] text-[#6f5568] dark:text-[#c6a9bf]">Daftar id kategori untuk chip “Semua APK”, dipisah koma. Kosongkan = ikut keanggotaan di tab Baris 2.</p>
            </div>
            <button type="submit" class="btn-primary mt-1 px-4 py-2 text-xs">
                <i data-lucide="save" class="h-3.5 w-3.5"></i> Simpan label grup
            </button>
        </form>
    </div>
<?php endif; ?>

<?php if ($tab === 'kategori'): ?>
    <div class="card p-4 sm:p-5">
        <h2 class="mb-1 text-sm font-black text-[#241520] dark:text-[#f7ecf3]">Baris 2 · Kategori</h2>
        <p class="mb-3 text-[11px] text-[#6b5563] dark:text-[#c9aec4]">
            Kategori yang tampil sebagai chip di toko (🌟 Semua APK + 🤖 AI &amp; Bot dst.).
            Sakelar Buka/Tutup mengubah situs untuk SEMUA pengunjung; chip grup sebelahnya
            menentukan kategori ini masuk baris grup atas yang mana (tab Baris 1).
            Subkategorinya diatur di tab <a href="/admin/pengaturan?tab=sub" class="font-bold accent underline">Baris 3 · Subkategori</a>.
        </p>

        <ul class="space-y-2">
            <?php foreach ($cats as $i => $c):
                $isOpen = (int) $c['is_open'] === 1;
                $subCount = count($subcats[$c['id']] ?? []); ?>
                <li class="rounded-2xl border border-[#f6dbe6] dark:border-[#3d2340] p-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="truncate text-xs font-bold text-[#241520] dark:text-[#f7ecf3]"><?= e(($c['emoji'] !== '' ? $c['emoji'] . ' ' : '') . $c['name']) ?></p>
                            <p class="text-[11px]">
                                <span class="chip bg-pink-100 text-pink-800 dark:bg-pink-500/20 dark:text-pink-200 ring-pink-200 dark:ring-pink-400/30"
                                      data-nav-group-label="<?= e($c['id']) ?>"><?= e(nav_groups()[(string) ($c['nav_group'] ?? '')]['name'] ?? 'Tanpa grup') ?></span>
                            </p>
                            <p class="text-[10px] text-[#6f5568] dark:text-[#c6a9bf]">
                                Alamat halaman: <code><?= e($c['id']) ?></code> (tidak bisa diubah) · <?= $subCount ?> subkategori
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <form action="/admin/kategori" method="post" class="flex items-center gap-1">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="move">
                                <input type="hidden" name="id" value="<?= e($c['id']) ?>">
                                <button name="direction" value="up" <?= $i === 0 ? 'disabled' : '' ?>
                                        class="chip h-6 w-6 justify-center bg-white dark:bg-[#1a1021] p-0 text-[#5c4354] dark:text-[#dcc4d6] ring-[#f0d3e0] dark:ring-[#4a2b50] hover:bg-pink-50 dark:hover:bg-pink-500/10 disabled:opacity-40"
                                        aria-label="Naikkan posisi <?= e($c['name']) ?>">↑</button>
                                <button name="direction" value="down" <?= $i === count($cats) - 1 ? 'disabled' : '' ?>
                                        class="chip h-6 w-6 justify-center bg-white dark:bg-[#1a1021] p-0 text-[#5c4354] dark:text-[#dcc4d6] ring-[#f0d3e0] dark:ring-[#4a2b50] hover:bg-pink-50 dark:hover:bg-pink-500/10 disabled:opacity-40"
                                        aria-label="Turunkan posisi <?= e($c['name']) ?>">↓</button>
                            </form>
                            <span class="flex items-center gap-1 text-[10px] font-bold <?= $isOpen ? 'text-emerald-700 dark:text-emerald-300' : 'text-[#6f5568] dark:text-[#c6a9bf]' ?>"
                                  data-cat-label="<?= e($c['id']) ?>">
                                <span class="h-1.5 w-1.5 rounded-full <?= $isOpen ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                                <?= $isOpen ? 'Buka' : 'Tutup' ?>
                            </span>
                            <?php bby_switch($isOpen, 'data-cat-toggle', $c['id'], 'Buka atau tutup kategori ' . $c['name']); ?>
                        </div>
                    </div>

                    <div class="mt-2 flex flex-wrap items-start gap-2">
                        <form action="/admin/kategori" method="post" class="flex flex-1 flex-wrap items-center gap-1.5">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="save">
                            <input type="hidden" name="id" value="<?= e($c['id']) ?>">
                            <input type="hidden" name="nav_group" value="<?= e((string) ($c['nav_group'] ?? '')) ?>">
                            <input type="hidden" name="nav_sort" value="<?= e((string) ($c['nav_sort'] ?? 0)) ?>">
                            <input name="emoji" value="<?= e($c['emoji']) ?>" maxlength="8"
                                   class="field w-12 px-2 py-1.5 text-center text-xs"
                                   aria-label="Ikon emoji untuk <?= e($c['name']) ?>" placeholder="🎨">
                            <input name="name" value="<?= e($c['name']) ?>" required maxlength="60"
                                   class="field min-w-[7rem] flex-1 py-1.5 text-xs"
                                   aria-label="Nama kategori <?= e($c['id']) ?>">
                            <button type="submit" class="btn-primary px-3 py-1.5 text-[11px]">
                                <i data-lucide="save" class="h-3 w-3"></i> Simpan
                            </button>
                        </form>
                        <div class="flex flex-wrap items-center gap-1">
                            <?php foreach (nav_groups() as $ngid => $ng):
                                $inGroup = (string) ($c['nav_group'] ?? '') === $ngid; ?>
                                <button type="button" data-nav-toggle="<?= e($c['id']) ?>" data-nav-group="<?= e($ngid) ?>"
                                        aria-pressed="<?= $inGroup ? 'true' : 'false' ?>"
                                        class="chip <?= $inGroup ? 'bg-pink-700 text-white ring-pink-700' : 'bg-white dark:bg-[#1a1021] text-[#5c4354] dark:text-[#dcc4d6] ring-[#f0d3e0] dark:ring-[#4a2b50] hover:bg-pink-50 dark:hover:bg-pink-500/10' ?>">
                                    <?= $inGroup ? '✓ ' : '' ?><?= e($ng['name']) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                        <form action="/admin/kategori" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= e($c['id']) ?>">
                            <button type="submit" class="btn-quiet px-3 py-1.5 text-[11px]"
                                    onclick="return confirm(<?= e(json_encode('Hapus kategori ' . $c['name'] . '? Subkategori kosong ikut terhapus. Kategori yang masih dipakai produk tidak bisa dihapus.')) ?>)">
                                <i data-lucide="trash-2" class="h-3 w-3"></i> Hapus
                            </button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>

        <form action="/admin/kategori" method="post" class="mt-4 rounded-2xl bg-[#fdf6f9] dark:bg-[#140b1a] p-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <p class="mb-2 text-xs font-black text-[#241520] dark:text-[#f7ecf3]">Tambah kategori baru</p>
            <div class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="new-cat-emoji" class="mb-1 block text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Ikon emoji (opsional)</label>
                    <input id="new-cat-emoji" name="emoji" maxlength="8" placeholder="📱"
                           class="field w-16 px-2 py-1.5 text-center text-sm">
                </div>
                <div class="min-w-[9rem] flex-1">
                    <label for="new-cat-name" class="mb-1 block text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">
                        Nama kategori <span class="font-normal">(contoh: Aplikasi Premium)</span>
                    </label>
                    <input id="new-cat-name" name="name" required maxlength="60"
                           class="field py-1.5 text-sm" data-pill-name="new-cat-pill" data-pill-emoji="new-cat-emoji">
                </div>
                <button type="submit" class="btn-primary px-3 py-2 text-xs">
                    <i data-lucide="plus" class="h-3.5 w-3.5"></i> Tambah kategori
                </button>
            </div>
            <?php bby_emoji_picks($emojiPicks, 'new-cat-emoji'); ?>
            <p class="mt-2 text-[11px] text-[#6f5568] dark:text-[#c6a9bf]">
                Pratinjau tombol: <span id="new-cat-pill" class="nav-pill">Contoh</span>
            </p>
            <p class="mt-1 text-[10px] text-[#6f5568] dark:text-[#c6a9bf]">
                Alamat halaman (ID) dan urutan dibuat otomatis dari nama. Tidak perlu diisi.
            </p>
            <details class="mt-2">
                <summary class="cursor-pointer text-[11px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Pengaturan lanjutan (opsional)</summary>
                <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-3">
                    <div>
                        <label for="new-cat-id" class="mb-1 block text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Alamat halaman (ID) - kosongkan = otomatis</label>
                        <input id="new-cat-id" name="id" maxlength="40" placeholder="dibuat otomatis"
                               class="field py-1.5 text-xs">
                    </div>
                    <div>
                        <label for="new-cat-sort" class="mb-1 block text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Angka urutan - kosongkan = otomatis di akhir</label>
                        <input id="new-cat-sort" name="sort" type="number" placeholder="otomatis"
                               class="field py-1.5 text-xs">
                        <p class="mt-0.5 text-[10px] text-[#6f5568] dark:text-[#c6a9bf]">Makin kecil angkanya, makin awal tampil.</p>
                    </div>
                    <div>
                        <label for="new-cat-nav-group" class="mb-1 block text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Baris grup atas</label>
                        <select id="new-cat-nav-group" name="nav_group" class="field py-1.5 text-xs">
                            <option value="">Tanpa grup (tidak tampil di baris atas)</option>
                            <?php foreach (nav_groups() as $ngid => $ng): ?>
                                <option value="<?= e($ngid) ?>"><?= e($ng['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="mt-0.5 text-[10px] text-[#6f5568] dark:text-[#c6a9bf]">Grup APK = ikut chip “Semua APK”.</p>
                    </div>
                    <div>
                        <label for="new-cat-nav-sort" class="mb-1 block text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Urutan di baris grup / chip</label>
                        <input id="new-cat-nav-sort" name="nav_sort" type="number" placeholder="otomatis"
                               class="field py-1.5 text-xs">
                        <p class="mt-0.5 text-[10px] text-[#6f5568] dark:text-[#c6a9bf]">Makin kecil angkanya, makin awal.</p>
                    </div>
                </div>
            </details>
        </form>
    </div>
<?php endif; ?>

<?php if ($tab === 'sub'): ?>
    <div class="card p-4 sm:p-5">
        <h2 class="mb-1 text-sm font-black text-[#241520] dark:text-[#f7ecf3]">Baris 3 · Subkategori</h2>
        <p class="mb-3 text-[11px] text-[#6b5563] dark:text-[#c9aec4]">
            Muncul sebagai baris kedua saat pembeli membuka kategori induknya. Produk dihubungkan ke subkategori lewat menu Produk &amp; Stok → Edit.
        </p>

        <?php foreach ($cats as $c):
            $subs = $subcats[$c['id']] ?? []; ?>
            <div class="mb-3 rounded-2xl border border-[#f6dbe6] dark:border-[#3d2340] p-3">
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <p class="text-xs font-black text-[#241520] dark:text-[#f7ecf3]"><?= e(($c['emoji'] !== '' ? $c['emoji'] . ' ' : '') . $c['name']) ?></p>
                    <span class="chip bg-pink-100 text-pink-800 dark:bg-pink-500/20 dark:text-pink-200 ring-pink-200 dark:ring-pink-400/30"><?= count($subs) ?> subkategori</span>
                </div>

                <?php if (!$subs): ?>
                    <p class="mb-2 text-[11px] text-[#6f5568] dark:text-[#c6a9bf]">Belum ada subkategori. Tambahkan di bawah.</p>
                <?php else: ?>
                    <ul class="mb-3 space-y-1.5">
                        <?php foreach ($subs as $j => $s):
                            $sOpen = (int) $s['is_open'] === 1; ?>
                            <li class="flex flex-wrap items-center gap-1.5 rounded-xl bg-[#fdf6f9] dark:bg-[#140b1a] px-2 py-1.5">
                                <form action="/admin/subkategori" method="post" class="flex items-center gap-0.5">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="move">
                                    <input type="hidden" name="id" value="<?= e($s['id']) ?>">
                                    <button name="direction" value="up" <?= $j === 0 ? 'disabled' : '' ?>
                                            class="chip h-6 w-6 justify-center bg-white dark:bg-[#1a1021] p-0 text-[#5c4354] dark:text-[#dcc4d6] ring-[#f0d3e0] dark:ring-[#4a2b50] hover:bg-pink-50 dark:hover:bg-pink-500/10 disabled:opacity-40"
                                            aria-label="Naikkan posisi <?= e($s['name']) ?>">↑</button>
                                    <button name="direction" value="down" <?= $j === count($subs) - 1 ? 'disabled' : '' ?>
                                            class="chip h-6 w-6 justify-center bg-white dark:bg-[#1a1021] p-0 text-[#5c4354] dark:text-[#dcc4d6] ring-[#f0d3e0] dark:ring-[#4a2b50] hover:bg-pink-50 dark:hover:bg-pink-500/10 disabled:opacity-40"
                                            aria-label="Turunkan posisi <?= e($s['name']) ?>">↓</button>
                                </form>

                                <div class="flex items-center gap-1.5">
                                    <?php bby_switch($sOpen, 'data-sub-toggle', $s['id'], 'Buka atau tutup subkategori ' . $s['name']); ?>
                                    <span class="text-[10px] font-bold <?= $sOpen ? 'text-emerald-700 dark:text-emerald-300' : 'text-[#6f5568] dark:text-[#c6a9bf]' ?>"
                                          data-sub-label="<?= e($s['id']) ?>"><?= $sOpen ? 'Buka' : 'Tutup' ?></span>
                                </div>

                                <form action="/admin/subkategori" method="post" class="flex flex-1 flex-wrap items-center gap-1.5">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="save">
                                    <input type="hidden" name="id" value="<?= e($s['id']) ?>">
                                    <input type="hidden" name="category_id" value="<?= e($s['category_id']) ?>">
                                    <input name="emoji" value="<?= e($s['emoji']) ?>" maxlength="8"
                                           class="field w-12 px-2 py-1 text-center text-xs"
                                           aria-label="Ikon emoji untuk <?= e($s['name']) ?>" placeholder="✨">
                                    <input name="name" value="<?= e($s['name']) ?>" required maxlength="60"
                                           class="field min-w-[6rem] flex-1 py-1 text-xs"
                                           aria-label="Nama subkategori <?= e($s['id']) ?>">
                                    <button type="submit" class="btn-primary px-2.5 py-1 text-[10px]">Simpan</button>
                                </form>
                                <form action="/admin/subkategori" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= e($s['id']) ?>">
                                    <button type="submit" class="btn-quiet px-2.5 py-1 text-[10px]"
                                            onclick="return confirm(<?= e(json_encode('Hapus subkategori ' . $s['name'] . '? Subkategori yang masih dipakai produk tidak bisa dihapus.')) ?>)">Hapus</button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <form action="/admin/subkategori" method="post" class="rounded-xl border border-dashed border-[#f0d3e0] dark:border-[#4a2b50] p-2.5">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="category_id" value="<?= e($c['id']) ?>">
                    <div class="flex flex-wrap items-end gap-1.5">
                        <div>
                            <label for="sub-emoji-<?= e($c['id']) ?>" class="mb-1 block text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Emoji</label>
                            <input id="sub-emoji-<?= e($c['id']) ?>" name="emoji" maxlength="8" placeholder="✨"
                                   class="field w-14 px-2 py-1 text-center text-xs">
                        </div>
                        <div class="min-w-[7rem] flex-1">
                            <label for="sub-name-<?= e($c['id']) ?>" class="mb-1 block text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">
                                Nama subkategori <span class="font-normal">(contoh: Canva)</span>
                            </label>
                            <input id="sub-name-<?= e($c['id']) ?>" name="name" required maxlength="60"
                                   class="field py-1 text-xs" data-pill-name="sub-pill-<?= e($c['id']) ?>" data-pill-emoji="sub-emoji-<?= e($c['id']) ?>">
                        </div>
                        <button type="submit" class="btn-primary px-2.5 py-1.5 text-[10px]">
                            <i data-lucide="plus" class="h-3 w-3"></i> Tambah subkategori
                        </button>
                    </div>
                    <?php bby_emoji_picks($emojiPicks, 'sub-emoji-' . $c['id']); ?>
                    <p class="mt-1.5 text-[10px] text-[#6f5568] dark:text-[#c6a9bf]">
                        Pratinjau: <span id="sub-pill-<?= e($c['id']) ?>" class="nav-pill">Contoh</span>
                    </p>
                    <details class="mt-1.5">
                        <summary class="cursor-pointer text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Pengaturan lanjutan (opsional)</summary>
                        <div class="mt-1.5 flex flex-wrap gap-2">
                            <input name="id" maxlength="40" placeholder="ID otomatis" class="field w-32 py-1 text-xs" aria-label="ID subkategori (opsional)">
                            <input name="sort" type="number" placeholder="urutan otomatis" class="field w-28 py-1 text-xs" aria-label="Urutan subkategori (opsional)">
                        </div>
                    </details>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
