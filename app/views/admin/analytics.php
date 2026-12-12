<?php
/**
 * Ringkasan penjualan untuk pemilik toko.
 * @var array $summary dari admin_analytics()
 */
declare(strict_types=1);

$d = $summary;
$series = $d['series'];
$maxOmzet = 1;
foreach ($series as $s) {
    $maxOmzet = max($maxOmzet, (int) $s['omzet']);
}
$cards = [
    ['Omzet 7 hari', rupiah($d['omzet7']), $d['order7'] . ' pesanan', 'calendar-days'],
    ['Omzet 30 hari', rupiah($d['omzet30']), $d['order30'] . ' pesanan', 'trending-up'],
    ['Rata-rata / pesanan', rupiah($d['aov30']), '30 hari terakhir', 'calculator'],
    ['Total omzet', rupiah($d['omzetAll']), 'sejak awal (tanpa batal)', 'wallet'],
];
?>
<div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
    <?php foreach ($cards as [$label, $value, $sub, $icon]): ?>
        <div class="card p-4">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold uppercase tracking-wide text-[#6b5563] dark:text-[#c9aec4]"><?= e($label) ?></p>
                <i data-lucide="<?= e($icon) ?>" class="h-4 w-4 text-pink-600 dark:text-pink-300"></i>
            </div>
            <p class="mt-1 text-xl font-black text-[#241520] dark:text-[#f7ecf3]"><?= e($value) ?></p>
            <p class="text-[10px] text-[#6f5568] dark:text-[#c6a9bf]"><?= e($sub) ?></p>
        </div>
    <?php endforeach; ?>
</div>

<div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-3">
    <div class="card p-4 sm:p-5 xl:col-span-2">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-black text-[#241520] dark:text-[#f7ecf3]">Omzet 30 hari terakhir</h2>
                <p class="text-[11px] text-[#6b5563] dark:text-[#c9aec4]">Tinggi batang = omzet hari itu. Arahkan kursor untuk angka.</p>
            </div>
            <a href="/admin/ringkasan.csv" class="btn-quiet px-3 py-1.5 text-[11px]">
                <i data-lucide="download" class="h-3.5 w-3.5"></i> Ekspor CSV
            </a>
        </div>

        <div class="flex h-32 items-end gap-1 border-b border-[#f6dbe6] pb-1 dark:border-[#3d2340]" role="img"
             aria-label="Grafik omzet harian 30 hari terakhir">
            <?php foreach ($series as $s):
                $h = (int) $s['omzet'] > 0 ? max(4, (int) round((int) $s['omzet'] / $maxOmzet * 120)) : 2; ?>
                <div class="flex flex-1 flex-col items-center justify-end" title="<?= e($s['date']) ?>: <?= e(rupiah((int) $s['omzet'])) ?> (<?= (int) $s['count'] ?> pesanan)">
                    <div class="w-full rounded-t <?= (int) $s['omzet'] > 0 ? 'bg-pink-600 dark:bg-pink-400' : 'bg-pink-200 dark:bg-pink-500/25' ?>"
                         style="height: <?= $h ?>px"></div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="mt-1 flex justify-between text-[10px] text-[#6f5568] dark:text-[#c6a9bf]">
            <span><?= e(substr($series[0]['date'], 5)) ?></span>
            <span>hari ini</span>
        </div>

        <table class="mt-4 w-full text-left text-xs">
            <thead>
                <tr class="border-b border-[#f6dbe6] dark:border-[#3d2340]">
                    <th class="table-head py-1.5">Status pesanan</th>
                    <th class="table-head py-1.5 text-right">Jumlah</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#f6dbe6] dark:divide-[#3d2340]">
                <?php foreach ($d['statuses'] as $st => $n): ?>
                    <tr>
                        <td class="py-1.5 font-semibold text-[#241520] dark:text-[#f7ecf3]"><?= e(ORDER_STATUSES[$st] ?? $st) ?></td>
                        <td class="py-1.5 text-right font-bold"><?= (int) $n ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="card p-4 sm:p-5">
        <h2 class="mb-2 text-sm font-black text-[#241520] dark:text-[#f7ecf3]">Produk terlaris (30 hari)</h2>
        <?php if (!$d['top']): ?>
            <p class="text-[11px] text-[#6f5568] dark:text-[#c6a9bf]">Belum ada penjualan dalam 30 hari terakhir.</p>
        <?php else: ?>
            <ol class="space-y-2">
                <?php foreach ($d['top'] as $i => $row): ?>
                    <li class="flex items-center gap-2">
                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-pink-100 text-[10px] font-black text-pink-800 dark:bg-pink-500/20 dark:text-pink-200"><?= $i + 1 ?></span>
                        <span class="min-w-0 flex-1 truncate text-[11px] font-bold text-[#241520] dark:text-[#f7ecf3]"><?= e($row['product_name']) ?></span>
                        <span class="shrink-0 text-[10px] font-bold text-[#6b5563] dark:text-[#c9aec4]"><?= (int) $row['qty'] ?>× · <?= e(rupiah((int) $row['rev'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </div>
</div>
