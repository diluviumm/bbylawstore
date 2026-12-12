<?php
/**
 * Pengaturan toko + kelola kategori (bar atas) & subkategori (bar bawah).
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
?>
<div class="grid grid-cols-1 gap-4 xl:grid-cols-3">

    <div class="card p-4 sm:p-5 xl:col-span-2">
        <h2 class="mb-1 text-sm font-black text-[#241520] dark:text-[#f7ecf3]">Informasi toko</h2>
        <p class="mb-3 text-[11px] text-[#6b5563] dark:text-[#c9aec4]">Perubahan langsung berlaku di seluruh halaman.</p>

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

    <div class="card p-4 sm:p-5">
        <h2 class="mb-1 text-sm font-black text-[#241520] dark:text-[#f7ecf3]">Ringkasan kategori</h2>
        <p class="mb-3 text-[11px] text-[#6b5563] dark:text-[#c9aec4]">
            Bar atas = kategori utama. Bar bawah = subkategori yang muncul saat kategori dipilih pembeli.
        </p>
        <ul class="space-y-1.5 text-[11px] font-bold text-[#241520] dark:text-[#f7ecf3]">
            <?php foreach ($cats as $c): ?>
                <li class="flex items-center justify-between gap-2 rounded-xl border border-[#f6dbe6] dark:border-[#3d2340] px-2.5 py-1.5">
                    <span class="truncate"><?= e($c['emoji'] . ' ' . $c['name']) ?></span>
                    <span class="shrink-0 rounded-full bg-pink-100 dark:bg-pink-500/20 px-2 py-0.5 text-[10px] text-pink-800 dark:text-pink-200">
                        <?= count($subcats[$c['id']] ?? []) ?> sub
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>

<div class="card mt-4 p-4 sm:p-5">
    <h2 class="mb-1 text-sm font-black text-[#241520] dark:text-[#f7ecf3]">Kategori (bar atas)</h2>
    <p class="mb-3 text-[11px] text-[#6b5563] dark:text-[#c9aec4]">
        Sakelar mengubah situs untuk SEMUA pengunjung. Menghapus kategori hanya bisa bila tidak ada produk di dalamnya.
    </p>

    <ul class="space-y-2">
        <?php foreach ($cats as $c):
            $isOpen = (int) $c['is_open'] === 1; ?>
            <li class="rounded-2xl border border-[#f6dbe6] dark:border-[#3d2340] p-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="min-w-0 truncate text-xs font-bold text-[#241520] dark:text-[#f7ecf3]"><?= e($c['emoji'] . ' ' . $c['name']) ?> <span class="font-mono text-[10px] font-normal text-[#6f5568] dark:text-[#c6a9bf]"><?= e($c['id']) ?></span></p>
                    <div class="flex items-center gap-2">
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
                        <input name="emoji" value="<?= e($c['emoji']) ?>" maxlength="8" class="field w-14 px-2 py-1.5 text-center text-xs" aria-label="Emoji <?= e($c['name']) ?>">
                        <input name="name" value="<?= e($c['name']) ?>" required maxlength="60" class="field min-w-[7rem] flex-1 py-1.5 text-xs" aria-label="Nama kategori <?= e($c['id']) ?>">
                        <input name="sort" type="number" value="<?= (int) $c['sort'] ?>" class="field w-20 py-1.5 text-xs" aria-label="Urutan <?= e($c['name']) ?>">
                        <button type="submit" class="btn-primary px-3 py-1.5 text-[11px]">
                            <i data-lucide="save" class="h-3 w-3"></i> Simpan
                        </button>
                    </form>
                    <form action="/admin/kategori" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= e($c['id']) ?>">
                        <button type="submit" class="btn-quiet px-3 py-1.5 text-[11px]"
                                onclick="return confirm(<?= e(json_encode('Hapus kategori ' . $c['name'] . '? Subkategori kosong ikut terhapus.')) ?>)">
                            <i data-lucide="trash-2" class="h-3 w-3"></i> Hapus
                        </button>
                    </form>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>

    <form action="/admin/kategori" method="post" class="mt-3 flex flex-wrap items-end gap-1.5 rounded-2xl bg-[#fdf6f9] dark:bg-[#140b1a] p-3">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <div>
            <label for="new-cat-id" class="mb-1 block text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">ID (slug)</label>
            <input id="new-cat-id" name="id" required pattern="[a-z0-9][a-z0-9-]*" maxlength="40" placeholder="aplikasi" class="field w-32 py-1.5 text-xs">
        </div>
        <div>
            <label for="new-cat-emoji" class="mb-1 block text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Emoji</label>
            <input id="new-cat-emoji" name="emoji" maxlength="8" placeholder="📱" class="field w-14 px-2 py-1.5 text-center text-xs">
        </div>
        <div class="min-w-[8rem] flex-1">
            <label for="new-cat-name" class="mb-1 block text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Nama kategori</label>
            <input id="new-cat-name" name="name" required maxlength="60" placeholder="Aplikasi" class="field py-1.5 text-xs">
        </div>
        <div>
            <label for="new-cat-sort" class="mb-1 block text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Urutan</label>
            <input id="new-cat-sort" name="sort" type="number" value="90" class="field w-20 py-1.5 text-xs">
        </div>
        <button type="submit" class="btn-primary px-3 py-1.5 text-[11px]">
            <i data-lucide="plus" class="h-3 w-3"></i> Tambah kategori
        </button>
    </form>
</div>

<div class="card mt-4 p-4 sm:p-5">
    <h2 class="mb-1 text-sm font-black text-[#241520] dark:text-[#f7ecf3]">Subkategori (bar bawah)</h2>
    <p class="mb-3 text-[11px] text-[#6b5563] dark:text-[#c9aec4]">
        Muncul sebagai bar kedua saat pembeli membuka kategori induknya. Produk dihubungkan ke subkategori lewat menu Produk &amp; Stok → Edit.
    </p>

    <?php foreach ($cats as $c): ?>
        <div class="mb-3 rounded-2xl border border-[#f6dbe6] dark:border-[#3d2340] p-3">
            <p class="mb-2 text-xs font-black text-[#241520] dark:text-[#f7ecf3]"><?= e($c['emoji'] . ' ' . $c['name']) ?></p>

            <?php if (empty($subcats[$c['id']])): ?>
                <p class="mb-2 text-[11px] text-[#6f5568] dark:text-[#c6a9bf]">Belum ada subkategori.</p>
            <?php else: ?>
                <ul class="mb-2 space-y-1.5">
                    <?php foreach ($subcats[$c['id']] as $s):
                        $sOpen = (int) $s['is_open'] === 1; ?>
                        <li class="flex flex-wrap items-center gap-1.5 rounded-xl bg-[#fdf6f9] dark:bg-[#140b1a] px-2 py-1.5">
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
                                <input name="emoji" value="<?= e($s['emoji']) ?>" maxlength="8" class="field w-12 px-2 py-1 text-xs text-center" aria-label="Emoji <?= e($s['name']) ?>">
                                <input name="name" value="<?= e($s['name']) ?>" required maxlength="60" class="field min-w-[6rem] flex-1 py-1 text-xs" aria-label="Nama subkategori <?= e($s['id']) ?>">
                                <input name="sort" type="number" value="<?= (int) $s['sort'] ?>" class="field w-16 py-1 text-xs" aria-label="Urutan <?= e($s['name']) ?>">
                                <button type="submit" class="btn-primary px-2.5 py-1 text-[10px]">Simpan</button>
                            </form>
                            <form action="/admin/subkategori" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= e($s['id']) ?>">
                                <button type="submit" class="btn-quiet px-2.5 py-1 text-[10px]"
                                        onclick="return confirm(<?= e(json_encode('Hapus subkategori ' . $s['name'] . '?')) ?>)">Hapus</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form action="/admin/subkategori" method="post" class="flex flex-wrap items-center gap-1.5">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="category_id" value="<?= e($c['id']) ?>">
                <input name="id" required pattern="[a-z0-9][a-z0-9-]*" maxlength="40" placeholder="id-sub" class="field w-28 py-1 text-xs" aria-label="ID subkategori baru untuk <?= e($c['name']) ?>">
                <input name="emoji" maxlength="8" placeholder="✨" class="field w-12 px-2 py-1 text-center text-xs" aria-label="Emoji subkategori baru">
                <input name="name" required maxlength="60" placeholder="Nama subkategori" class="field min-w-[7rem] flex-1 py-1 text-xs" aria-label="Nama subkategori baru">
                <input name="sort" type="number" value="0" class="field w-16 py-1 text-xs" aria-label="Urutan subkategori baru">
                <button type="submit" class="btn-primary px-2.5 py-1 text-[10px]">Tambah</button>
            </form>
        </div>
    <?php endforeach; ?>
</div>
