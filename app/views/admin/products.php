<?php
/**
 * Kelola produk + stok per varian.
 * @var array $products, $cats, $subcats
 * @var array|null $edit
 */
declare(strict_types=1);

$catMap = [];
foreach ($cats as $c) {
    $catMap[$c['id']] = $c;
}
?>

<details class="card mb-4 overflow-x-clip p-4 sm:p-5">
    <summary class="flex cursor-pointer flex-wrap items-center gap-2 text-sm font-black text-[#241520] dark:text-[#f7ecf3]">
        <i data-lucide="plus-circle" class="h-4 w-4 text-pink-600 dark:text-pink-300"></i>
        Tambah produk baru
        <span class="text-[10px] font-semibold text-[#6f5568] dark:text-[#c6a9bf]">(klik untuk membuka form)</span>
    </summary>

    <form action="/admin/produk/tambah" method="post" class="mt-4 space-y-3">
        <?= csrf_field() ?>

        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <label for="n-name" class="mb-1 block text-[11px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Nama produk</label>
                <input id="n-name" name="name" type="text" required maxlength="120" class="field py-2 text-sm"
                       placeholder="Contoh: Netflix Premium 1 Bulan">
            </div>
            <div>
                <label for="n-badge" class="mb-1 block text-[11px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Badge (opsional)</label>
                <input id="n-badge" name="badge" type="text" maxlength="40" class="field py-2 text-sm" placeholder="Promo">
            </div>

            <div>
                <label for="n-cat" class="mb-1 block text-[11px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Kategori (bar atas)</label>
                <select id="n-cat" name="category_id" required class="field py-2 text-sm">
                    <?php foreach ($cats as $c): ?>
                        <option value="<?= e($c['id']) ?>">
                            <?= e(($c['emoji'] !== '' ? $c['emoji'] . ' ' : '') . $c['name']) ?><?= (int) $c['is_open'] === 1 ? '' : ' (tutup)' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="n-sub" class="mb-1 block text-[11px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Subkategori (bar bawah, opsional)</label>
                <select id="n-sub" name="subcategory_id" class="field py-2 text-sm">
                    <option value="">— Tanpa subkategori —</option>
                    <?php foreach ($subcats as $cid => $list): ?>
                        <optgroup label="<?= e($catMap[$cid]['name'] ?? $cid) ?>">
                            <?php foreach ($list as $s): ?>
                                <option value="<?= e($s['id']) ?>"><?= e(($s['emoji'] !== '' ? $s['emoji'] . ' ' : '') . $s['name']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
                <p class="mt-0.5 text-[10px] text-[#6f5568] dark:text-[#c6a9bf]">Subkategori dari kategori lain otomatis dikosongkan.</p>
            </div>
            <div>
                <label for="n-icon" class="mb-1 block text-[11px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Ikon (emoji)</label>
                <input id="n-icon" name="icon" type="text" maxlength="8" class="field py-2 text-sm" placeholder="🎬">
            </div>

            <div class="sm:col-span-3">
                <label for="n-subtext" class="mb-1 block text-[11px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Subteks singkat (opsional)</label>
                <input id="n-subtext" name="subtext" type="text" maxlength="80" class="field py-2 text-sm"
                       placeholder="Contoh: Full garansi 30 hari">
            </div>
            <div class="sm:col-span-2">
                <label for="n-desc" class="mb-1 block text-[11px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Deskripsi (opsional)</label>
                <textarea id="n-desc" name="description" rows="3" maxlength="2000" class="field py-2 text-sm"
                          placeholder="Jelaskan produk singkat, jelas, tanpa janji berlebihan."></textarea>
            </div>
            <div>
                <label for="n-features" class="mb-1 block text-[11px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Fitur (satu per baris, opsional)</label>
                <textarea id="n-features" name="features" rows="3" maxlength="2000" class="field py-2 text-sm"
                          placeholder="Akun private&#10;Garansi 30 hari"></textarea>
            </div>
        </div>

        <fieldset class="rounded-xl border border-[#f6dbe6] p-3 dark:border-[#3d2340]">
            <legend class="px-1 text-[11px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Paket / varian pertama (wajib)</legend>
            <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                <div>
                    <label for="n-vlabel" class="mb-1 block text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Nama paket</label>
                    <input id="n-vlabel" name="variant_label" type="text" maxlength="60" class="field py-1.5 text-xs" placeholder="1 Bulan">
                </div>
                <div>
                    <label for="n-vprice" class="mb-1 block text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Harga</label>
                    <input id="n-vprice" name="variant_price" type="number" min="0" step="500" class="field py-1.5 text-xs" placeholder="25000">
                </div>
                <div>
                    <label for="n-vmax" class="mb-1 block text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Harga maks (opsional)</label>
                    <input id="n-vmax" name="variant_price_max" type="number" min="0" step="500" class="field py-1.5 text-xs" placeholder="—">
                </div>
                <div>
                    <label for="n-vstock" class="mb-1 block text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Stok (kosong = ∞)</label>
                    <input id="n-vstock" name="variant_stock" type="number" min="0" class="field py-1.5 text-xs" placeholder="∞">
                </div>
            </div>
            <label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-[11px] font-bold text-[#241520] dark:text-[#f7ecf3]">
                <input type="checkbox" name="is_quote" value="1"
                       class="h-4 w-4 rounded border-[#f0d3e0] dark:border-[#4a2b50] text-pink-700 dark:text-pink-300 focus:ring-pink-500">
                Harga via chat (tanpa harga tetap)
            </label>
        </fieldset>

        <button type="submit" class="btn-primary px-4 py-2 text-xs">
            <i data-lucide="plus" class="h-3.5 w-3.5"></i> Tambah produk
        </button>
    </form>
</details>

<?php if ($edit): ?>
    <div class="card mb-4 overflow-x-clip p-4 sm:p-5">
        <div class="mb-3 flex items-start justify-between gap-2">
            <div>
                <h2 class="text-sm font-black text-[#241520] dark:text-[#f7ecf3]">Edit: <?= e($edit['name']) ?></h2>
                <p class="text-[11px] text-[#6b5563] dark:text-[#c9aec4]">ID <?= (int) $edit['id'] ?> • <?= e($catMap[$edit['category_id']]['name'] ?? $edit['category_name']) ?></p>
            </div>
            <a href="/admin/produk" class="chip bg-white dark:bg-[#1a1021] text-[#5c4354] dark:text-[#dcc4d6] ring-[#f0d3e0] dark:ring-[#4a2b50] hover:bg-pink-50 dark:hover:bg-pink-500/10">
                <i data-lucide="x" class="h-3 w-3"></i> Tutup
            </a>
        </div>

        <form action="/admin/produk/simpan" method="post" class="space-y-3">
            <?= csrf_field() ?>
            <input type="hidden" name="product_id" value="<?= (int) $edit['id'] ?>">

            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label for="p-name" class="mb-1 block text-[11px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Nama produk</label>
                    <input id="p-name" name="name" type="text" required maxlength="120" value="<?= e($edit['name']) ?>"
                           class="field py-2 text-sm">
                </div>
                <div>
                    <label for="p-badge" class="mb-1 block text-[11px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Badge</label>
                    <input id="p-badge" name="badge" type="text" maxlength="40" value="<?= e($edit['badge']) ?>"
                           class="field py-2 text-sm" placeholder="Promo">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                <div>
                    <label for="p-cat" class="mb-1 block text-[11px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Kategori (bar atas)</label>
                    <select id="p-cat" name="category_id" class="field py-2 text-sm">
                        <?php foreach ($cats as $c): ?>
                            <option value="<?= e($c['id']) ?>" <?= $edit['category_id'] === $c['id'] ? 'selected' : '' ?>>
                                <?= e(($c['emoji'] !== '' ? $c['emoji'] . ' ' : '') . $c['name']) ?><?= (int) $c['is_open'] === 1 ? '' : ' (tutup)' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="p-sub" class="mb-1 block text-[11px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Subkategori (bar bawah)</label>
                    <select id="p-sub" name="subcategory_id" class="field py-2 text-sm">
                        <option value="">— Tanpa subkategori —</option>
                        <?php foreach ($subcats as $cid => $list): ?>
                            <optgroup label="<?= e($catMap[$cid]['name'] ?? $cid) ?>">
                                <?php foreach ($list as $s): ?>
                                    <option value="<?= e($s['id']) ?>" <?= ($edit['subcategory_id'] ?? '') === $s['id'] ? 'selected' : '' ?>>
                                        <?= e(($s['emoji'] !== '' ? $s['emoji'] . ' ' : '') . $s['name']) ?><?= (int) $s['is_open'] === 1 ? '' : ' (tutup)' ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                    <p class="mt-0.5 text-[10px] text-[#6f5568] dark:text-[#c6a9bf]">Ganti kategori → subkategori lama otomatis dikosongkan.</p>
                </div>
            </div>

            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-bold text-[#241520] dark:text-[#f7ecf3]">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" <?= (int) $edit['is_active'] === 1 ? 'checked' : '' ?>
                       class="h-4 w-4 rounded border-[#f0d3e0] dark:border-[#4a2b50] text-pink-700 dark:text-pink-300 focus:ring-pink-500">
                Tampilkan di katalog
            </label>

            <?php if ((int) $edit['is_quote'] === 1): ?>
                <p class="rounded-xl bg-amber-50 px-3 py-2 text-[11px] font-semibold text-amber-900 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-200 dark:ring-amber-400/30">
                    Produk ini bertanda “Harga via chat”: harga varian di bawah tidak ditampilkan di toko
                    dan tidak bisa masuk keranjang — pembeli diarahkan ke konsultasi WhatsApp.
                </p>
            <?php endif; ?>

            <div class="relative overflow-x-auto" tabindex="0" role="region" aria-label="Tabel varian produk">
                <table class="w-full min-w-[500px] text-left text-xs">
                    <thead>
                        <tr class="border-b border-[#f6dbe6] dark:border-[#3d2340]">
                            <th class="table-head py-2 pr-3">Paket</th>
                            <th class="table-head py-2 pr-3">Harga</th>
                            <th class="table-head py-2 pr-3">Harga maks (opsional)</th>
                            <th class="table-head py-2">Stok</th>
                            <th class="table-head py-2"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($edit['variants'] as $v): ?>
                            <tr class="border-b border-[#f6dbe6]/60 dark:border-[#3d2340]/60 last:border-0">
                                <td class="py-2 pr-3 font-semibold text-[#241520] dark:text-[#f7ecf3]"><?= e($v['label']) ?></td>
                                <td class="py-2 pr-3">
                                    <label class="sr-only" for="price-<?= (int) $v['id'] ?>">Harga <?= e($v['label']) ?></label>
                                    <input id="price-<?= (int) $v['id'] ?>" name="price[<?= (int) $v['id'] ?>]" type="number" min="0" step="500"
                                           value="<?= (int) $v['price'] ?>" class="field py-1.5 text-xs">
                                </td>
                                <td class="py-2 pr-3">
                                    <label class="sr-only" for="pmax-<?= (int) $v['id'] ?>">Harga maks</label>
                                    <input id="pmax-<?= (int) $v['id'] ?>" name="price_max_<?= (int) $v['id'] ?>" type="number" min="0" step="500"
                                           value="<?= $v['price_max'] === null ? '' : (int) $v['price_max'] ?>" placeholder="—"
                                           class="field py-1.5 text-xs">
                                </td>
                                <td class="py-2">
                                    <div class="flex items-center gap-1.5">
                                        <label class="sr-only" for="stock-<?= (int) $v['id'] ?>">Stok</label>
                                        <input id="stock-<?= (int) $v['id'] ?>" type="text" inputmode="numeric"
                                               value="<?= $v['stock'] === null ? '' : (int) $v['stock'] ?>"
                                               placeholder="∞" data-stock-for="<?= (int) $v['id'] ?>"
                                               class="field w-20 py-1.5 text-xs">
                                        <span class="text-[10px] text-[#6f5568] dark:text-[#c6a9bf]" data-stock-label="<?= (int) $v['id'] ?>">
                                            <?= $v['stock'] === null ? 'tanpa batas' : ((int) $v['stock'] > 0 ? (int) $v['stock'] . ' tersisa' : 'habis') ?>
                                        </span>
                                    </div>
                                    <p class="mt-0.5 text-[10px] text-[#6f5568] dark:text-[#c6a9bf]">Kosongkan = tanpa batas</p>
                                </td>
                                <td class="py-2">
                                    <button type="submit" formaction="/admin/varian/hapus" name="variant_id" value="<?= (int) $v['id'] ?>"
                                            class="chip bg-rose-50 text-rose-700 ring-rose-200 hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300 dark:ring-rose-400/30"
                                            onclick="return confirm('Hapus paket <?= e($v['label']) ?>? Paket yang pernah dipesan hanya akan dinonaktifkan.')"
                                            aria-label="Hapus paket <?= e($v['label']) ?>">
                                        <i data-lucide="trash-2" class="h-3 w-3"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap gap-2 border-t border-[#f6dbe6] dark:border-[#3d2340] pt-3">
                <button type="submit" id="save-product" class="btn-primary px-4 py-2 text-xs">
                    <i data-lucide="save" class="h-3.5 w-3.5"></i> Simpan perubahan
                </button>
                <a href="/produk?id=<?= (int) $edit['id'] ?>" target="_blank" rel="noopener"
                   class="btn-quiet px-4 py-2 text-xs">
                    <i data-lucide="external-link" class="h-3.5 w-3.5"></i> Lihat di toko
                </a>
            </div>
            <p class="text-[10px] text-[#6f5568] dark:text-[#c6a9bf]">
                Stok disimpan otomatis saat kursor meninggalkan kolom. Riwayat perubahan tercatat di log audit.
            </p>
        </form>

        <form action="/admin/varian/tambah" method="post" class="mt-3 flex flex-wrap items-end gap-2 border-t border-[#f6dbe6] pt-3 dark:border-[#3d2340]">
            <?= csrf_field() ?>
            <input type="hidden" name="product_id" value="<?= (int) $edit['id'] ?>">
            <div class="min-w-[130px] flex-1">
                <label for="v-new-label" class="mb-1 block text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Paket baru</label>
                <input id="v-new-label" name="label" type="text" required maxlength="60" class="field py-1.5 text-xs" placeholder="Contoh: 3 Bulan">
            </div>
            <div>
                <label for="v-new-price" class="mb-1 block text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Harga</label>
                <input id="v-new-price" name="price" type="number" min="0" step="500" class="field w-24 py-1.5 text-xs">
            </div>
            <div>
                <label for="v-new-max" class="mb-1 block text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Harga maks</label>
                <input id="v-new-max" name="price_max" type="number" min="0" step="500" class="field w-24 py-1.5 text-xs" placeholder="—">
            </div>
            <div>
                <label for="v-new-stock" class="mb-1 block text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]">Stok</label>
                <input id="v-new-stock" name="stock" type="number" min="0" class="field w-20 py-1.5 text-xs" placeholder="∞">
            </div>
            <button type="submit" class="btn-quiet px-3 py-1.5 text-xs">
                <i data-lucide="plus" class="h-3 w-3"></i> Tambah paket
            </button>
        </form>
    </div>
<?php endif; ?>

<div class="card overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#f6dbe6] dark:border-[#3d2340] px-4 py-3 sm:px-5">
        <h2 class="text-xs font-black uppercase tracking-wider text-[#6b5563] dark:text-[#c9aec4]">
            <?= count($products) ?> produk
        </h2>
        <p class="text-[11px] text-[#6f5568] dark:text-[#c6a9bf]">Klik baris untuk mengedit harga &amp; stok</p>
    </div>
    <div class="relative overflow-x-auto" tabindex="0" role="region" aria-label="Tabel produk">
        <table class="w-full min-w-[640px] text-left text-xs">
            <thead class="bg-[#fdf6f9] dark:bg-[#140b1a]">
                <tr>
                    <th class="table-head px-4 py-2">Produk</th>
                    <th class="table-head px-3 py-2">Kategori</th>
                    <th class="table-head px-3 py-2">Varian</th>
                    <th class="table-head px-3 py-2 text-right">Harga mulai</th>
                    <th class="table-head px-3 py-2 text-center">Stok</th>
                    <th class="table-head px-4 py-2"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#f6dbe6] dark:divide-[#3d2340]">
                <?php foreach ($products as $p):
                    $minPrice = min(array_column($p['variants'], 'price'));
                    $limited = 0;
                    $outOfStock = 0;
                    foreach ($p['variants'] as $v) {
                        if ($v['stock'] !== null) {
                            $limited++;
                            if ($v['stock'] <= 0) {
                                $outOfStock++;
                            }
                        }
                    }
                    ?>
                    <tr class="hover:bg-[#fdf6f9]/70 dark:bg-[#140b1a]/70">
                        <td class="px-4 py-2.5">
                            <p class="font-bold text-[#241520] dark:text-[#f7ecf3]">
                                <?= e($p['name']) ?>
                                <?php if ((int) $p['is_active'] === 0): ?>
                                    <span class="chip ml-1 bg-slate-100 text-slate-600 ring-slate-200 dark:bg-slate-500/10 dark:text-slate-300 dark:ring-slate-400/30">nonaktif</span>
                                <?php endif; ?>
                            </p>
                            <p class="text-[10px] text-[#6f5568] dark:text-[#c6a9bf]"><?= e($p['subtext']) ?></p>
                        </td>
                        <td class="px-3 py-2.5 text-[#5c4354] dark:text-[#dcc4d6]"><?= e($catMap[$p['category_id']]['name'] ?? $p['category_name']) ?></td>
                        <td class="px-3 py-2.5 text-[#5c4354] dark:text-[#dcc4d6]"><?= count($p['variants']) ?></td>
                        <td class="px-3 py-2.5 text-right font-bold text-[#241520] dark:text-[#f7ecf3]">
                            <?= (int) $p['is_quote'] === 1 ? 'Sesuai chat' : rupiah($minPrice) ?>
                        </td>
                        <td class="px-3 py-2.5 text-center">
                            <?php if ($limited === 0): ?>
                                <span class="chip bg-slate-100 text-slate-700 ring-slate-200">∞</span>
                            <?php elseif ($outOfStock > 0): ?>
                                <span class="chip bg-rose-100 text-rose-800 dark:text-rose-200 ring-rose-200"><?= $outOfStock ?> habis</span>
                            <?php else: ?>
                                <span class="chip bg-emerald-100 text-emerald-800 dark:text-emerald-200 ring-emerald-200">terbatas</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-2.5 text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="/admin/produk?edit=<?= (int) $p['id'] ?>" class="chip bg-white dark:bg-[#1a1021] text-[#5c4354] dark:text-[#dcc4d6] ring-[#f0d3e0] dark:ring-[#4a2b50] hover:bg-pink-50 dark:hover:bg-pink-500/10">
                                    <i data-lucide="pencil" class="h-3 w-3"></i> Edit
                                </a>
                                <form action="/admin/produk/hapus" method="post" class="inline"
                                      onsubmit="return confirm('Hapus produk <?= e($p['name']) ?>?\nProduk yang pernah dipesan hanya akan dinonaktifkan.')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                                    <button type="submit" class="chip bg-rose-50 text-rose-700 ring-rose-200 hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-300 dark:ring-rose-400/30"
                                            aria-label="Hapus <?= e($p['name']) ?>">
                                        <i data-lucide="trash-2" class="h-3 w-3"></i> Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
