<?php
/**
 * Audit log aktivitas admin.
 * @var array $rows
 * @var int $total, $page, $pages
 */
declare(strict_types=1);
?>
<div class="card overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#f6dbe6] dark:border-[#3d2340] px-4 py-3 sm:px-5">
        <h2 class="text-xs font-black uppercase tracking-wider text-[#6b5563] dark:text-[#c9aec4]">
            <?= (int) $total ?> catatan aktivitas
        </h2>
        <p class="text-[11px] text-[#6f5568] dark:text-[#c6a9bf]">Halaman <?= (int) $page ?> dari <?= (int) $pages ?></p>
    </div>

    <div class="relative overflow-x-auto" tabindex="0" role="region" aria-label="Tabel audit log">
        <table class="w-full min-w-[640px] text-left text-xs">
            <thead class="bg-[#fdf6f9] dark:bg-[#140b1a]">
                <tr>
                    <th class="table-head px-4 py-2">Waktu</th>
                    <th class="table-head px-3 py-2">Pelaku</th>
                    <th class="table-head px-3 py-2">Aksi</th>
                    <th class="table-head px-4 py-2">Detail</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#f6dbe6] dark:divide-[#3d2340]">
                <?php foreach ($rows as $r): ?>
                    <tr class="hover:bg-[#fdf6f9]/70 dark:hover:bg-[#140b1a]/70">
                        <td class="whitespace-nowrap px-4 py-2 text-[#5c4354] dark:text-[#dcc4d6]"><?= e($r['created_at']) ?></td>
                        <td class="px-3 py-2 font-bold text-[#241520] dark:text-[#f7ecf3]"><?= e($r['actor'] !== '' ? $r['actor'] : '-') ?></td>
                        <td class="px-3 py-2"><span class="chip bg-pink-100 text-pink-800 ring-pink-200 dark:bg-pink-500/20 dark:text-pink-200 dark:ring-pink-400/30"><?= e($r['action']) ?></span></td>
                        <td class="px-4 py-2 text-[#5c4354] dark:text-[#dcc4d6]"><?= e($r['detail']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                    <tr><td colspan="4" class="px-4 py-8 text-center text-[#6f5568] dark:text-[#c6a9bf]">Belum ada aktivitas.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
        <div class="flex items-center justify-between gap-2 border-t border-[#f6dbe6] dark:border-[#3d2340] px-4 py-3">
            <a href="/admin/audit?halaman=<?= max(1, (int) $page - 1) ?>" aria-disabled="<?= $page <= 1 ? 'true' : 'false' ?>"
               class="btn-quiet px-3 py-1.5 text-[11px] <?= $page <= 1 ? 'pointer-events-none opacity-50' : '' ?>">← Sebelumnya</a>
            <span class="text-[11px] font-bold text-[#6b5563] dark:text-[#c9aec4]"><?= (int) $page ?> / <?= (int) $pages ?></span>
            <a href="/admin/audit?halaman=<?= min((int) $pages, (int) $page + 1) ?>" aria-disabled="<?= $page >= $pages ? 'true' : 'false' ?>"
               class="btn-quiet px-3 py-1.5 text-[11px] <?= $page >= $pages ? 'pointer-events-none opacity-50' : '' ?>">Berikutnya →</a>
        </div>
    <?php endif; ?>
</div>
